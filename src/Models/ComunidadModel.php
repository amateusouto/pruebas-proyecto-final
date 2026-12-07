<?php
declare(strict_types=1);

namespace App\Models;

use PDO;
use Throwable;

final class ComunidadModel
{
    public function __construct(private PDO $pdo)
    {
    }

    public function listarIdNombre(): array
    {
        return $this->pdo->query(
            'SELECT id_comunidad, nombre FROM comunidades ORDER BY nombre'
        )->fetchAll();
    }

    public function listarConConteoUsuarios(): array
    {
        return $this->pdo->query(
            'SELECT c.id_comunidad, c.nombre, c.direccion, c.ciudad, c.codigo_postal,
                    COUNT(u.id_usuario) AS vecinos
             FROM comunidades c LEFT JOIN usuarios u ON u.id_comunidad = c.id_comunidad
             GROUP BY c.id_comunidad ORDER BY c.nombre'
        )->fetchAll();
    }

    public function listarPorAdministrador(int $usuarioId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT c.id_comunidad, c.nombre, c.direccion, c.ciudad, c.codigo_postal,
                    COUNT(u.id_usuario) AS vecinos
             FROM comunidades_administradores ca
             INNER JOIN comunidades c ON c.id_comunidad = ca.id_comunidad
             LEFT JOIN usuarios u ON u.id_comunidad = c.id_comunidad
             WHERE ca.id_usuario = :usuario
             GROUP BY c.id_comunidad
             ORDER BY c.nombre'
        );
        $stmt->execute([':usuario' => $usuarioId]);
        return $stmt->fetchAll();
    }

    public function perteneceAAdministrador(int $comunidadId, int $usuarioId): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM comunidades_administradores
             WHERE id_comunidad = :comunidad AND id_usuario = :usuario'
        );
        $stmt->execute([':comunidad' => $comunidadId, ':usuario' => $usuarioId]);
        return (int) $stmt->fetchColumn() === 1;
    }

    public function vincularAdministrador(int $comunidadId, int $usuarioId): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT IGNORE INTO comunidades_administradores (id_comunidad, id_usuario)
             VALUES (:comunidad, :usuario)'
        );
        $stmt->execute([':comunidad' => $comunidadId, ':usuario' => $usuarioId]);
    }

    public function existe(int $comunidadId): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM comunidades WHERE id_comunidad = :id'
        );
        $stmt->execute([':id' => $comunidadId]);
        return (int) $stmt->fetchColumn() === 1;
    }

    public function obtenerPorId(int $comunidadId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id_comunidad, nombre, direccion, ciudad, codigo_postal
             FROM comunidades
             WHERE id_comunidad = :id'
        );
        $stmt->execute([':id' => $comunidadId]);
        $comunidad = $stmt->fetch();
        return $comunidad ?: null;
    }

    public function crear(array $datos): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO comunidades (nombre, direccion, ciudad, codigo_postal)
             VALUES (:nombre, :direccion, :ciudad, :cp)'
        );
        $stmt->execute([
            ':nombre' => $datos['nombre'],
            ':direccion' => $datos['direccion'],
            ':ciudad' => $datos['ciudad'] ?: null,
            ':cp' => $datos['codigo_postal'] ?: null,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function actualizar(int $comunidadId, array $datos): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE comunidades
             SET nombre = :nombre, direccion = :direccion,
                 ciudad = :ciudad, codigo_postal = :cp
             WHERE id_comunidad = :id'
        );
        $stmt->execute([
            ':nombre' => $datos['nombre'],
            ':direccion' => $datos['direccion'],
            ':ciudad' => $datos['ciudad'] ?: null,
            ':cp' => $datos['codigo_postal'] ?: null,
            ':id' => $comunidadId,
        ]);
        return $stmt->rowCount() > 0 || $this->obtenerPorId($comunidadId) !== null;
    }

    public function tieneIncidencias(int $comunidadId): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*)
             FROM incidencias i
             INNER JOIN espacios e ON e.id_espacio = i.id_espacio
             WHERE e.id_comunidad = :comunidad'
        );
        $stmt->execute([':comunidad' => $comunidadId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function eliminar(int $comunidadId): bool
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM comunidades WHERE id_comunidad = :id'
        );
        $stmt->execute([':id' => $comunidadId]);
        return $stmt->rowCount() === 1;
    }

    public function registrarFincaConAdministrador(array $datos, UsuarioModel $usuarios): void
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                "INSERT INTO comunidades
                    (nombre, direccion, ciudad, codigo_postal, razon_social, nif,
                     direccion_fiscal, codigo_postal_fiscal, ciudad_fiscal,
                     email_facturacion, persona_contacto, estado_suscripcion, precio_mensual)
                 VALUES
                    (:nombre, :direccion, :ciudad, :cp, :razon, :nif,
                     :direccion_fiscal, :cp_fiscal, :ciudad_fiscal,
                     :email_facturacion, :contacto, 'sin_pago', 10.00)"
            );
            $stmt->execute([
                ':nombre' => $datos['nombre'],
                ':direccion' => $datos['direccion'],
                ':ciudad' => $datos['ciudad'],
                ':cp' => $datos['codigo_postal'],
                ':razon' => $datos['razon_social'],
                ':nif' => $datos['nif'],
                ':direccion_fiscal' => $datos['direccion_fiscal'],
                ':cp_fiscal' => $datos['codigo_postal_fiscal'],
                ':ciudad_fiscal' => $datos['ciudad_fiscal'],
                ':email_facturacion' => $datos['email_facturacion'],
                ':contacto' => $datos['persona_contacto'],
            ]);
            $comunidadId = (int) $this->pdo->lastInsertId();
            $usuarioId = $usuarios->crear(
                $datos['persona_contacto'],
                '',
                $datos['email'],
                $datos['password_hash'],
                'Administrador de finca',
                $comunidadId
            );
            $this->vincularAdministrador($comunidadId, $usuarioId);
            $this->pdo->commit();
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }

    public function crearParaAdministrador(int $usuarioId, array $datos, UsuarioModel $usuarios): int
    {
        $this->pdo->beginTransaction();
        try {
            $comunidadId = $this->crear($datos);
            $this->vincularAdministrador($comunidadId, $usuarioId);
            if (!$usuarios->actualizarComunidadActiva($usuarioId, $comunidadId)) {
                throw new \RuntimeException('No se pudo activar la finca para la cuenta.');
            }
            $this->pdo->commit();
            return $comunidadId;
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }

    public function seleccionarParaAdministrador(
        int $usuarioId,
        int $comunidadId,
        UsuarioModel $usuarios
    ): void {
        $this->pdo->beginTransaction();
        try {
            if (!$this->perteneceAAdministrador($comunidadId, $usuarioId)) {
                throw new \RuntimeException('La cuenta no administra la finca seleccionada.');
            }
            $this->vincularAdministrador($comunidadId, $usuarioId);
            if (!$usuarios->actualizarComunidadActiva($usuarioId, $comunidadId)) {
                throw new \RuntimeException('No se pudo cambiar la finca activa.');
            }
            $this->pdo->commit();
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }
}
