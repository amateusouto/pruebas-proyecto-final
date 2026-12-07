<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

final class UsuarioModel
{
    public function __construct(private PDO $pdo)
    {
    }

    public function buscarPorEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT u.id_usuario, u.nombre, u.email, u.password, u.id_comunidad, u.estado_cuenta, r.nombre AS rol
             FROM usuarios u
             INNER JOIN roles r ON r.id_rol = u.id_rol
             WHERE u.email = :email
             LIMIT 1'
        );
        $stmt->execute([':email' => $email]);
        $usuario = $stmt->fetch();
        return $usuario ?: null;
    }

    public function crear(
        string $nombre,
        string $apellidos,
        string $email,
        string $passwordHash,
        string $rol,
        ?int $comunidadId = null,
        string $estado = 'activa'
    ): int {
        $stmt = $this->pdo->prepare(
            'INSERT INTO usuarios (nombre, apellidos, email, password, id_rol, id_comunidad, estado_cuenta)
             VALUES (:nombre, :apellidos, :email, :password, :rol, :comunidad, :estado)'
        );
        $stmt->execute([
            ':nombre' => $nombre,
            ':apellidos' => $apellidos,
            ':email' => $email,
            ':password' => $passwordHash,
            ':rol' => $this->obtenerIdRol($rol),
            ':estado' => $estado,
            ':comunidad' => $comunidadId,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function listarEmpresasReparaciones(bool $todas = false): array
    {
        return $this->pdo->query(
            "SELECT u.id_usuario, u.nombre, u.email, u.estado_cuenta, u.especialidad
             FROM usuarios u INNER JOIN roles r ON r.id_rol = u.id_rol
             WHERE r.nombre = 'Empresa Reparaciones'" . ($todas ? '' : " AND u.estado_cuenta = 'activa'")
            . ($todas
                ? " ORDER BY CASE u.estado_cuenta
                    WHEN 'pendiente' THEN 0
                    WHEN 'activa' THEN 1
                    WHEN 'desactivada' THEN 2
                    ELSE 3
                   END, u.nombre"
                : ' ORDER BY u.nombre')
        )->fetchAll();
    }

    public function listarAdministradoresFinca(): array
    {
        return $this->pdo->query(
            "SELECT u.id_usuario, u.nombre, u.apellidos, u.email, u.estado_cuenta, c.nombre AS finca
             FROM usuarios u INNER JOIN roles r ON r.id_rol = u.id_rol
             LEFT JOIN comunidades c ON c.id_comunidad = u.id_comunidad
             WHERE r.nombre = 'Administrador de finca' ORDER BY u.nombre, u.apellidos"
        )->fetchAll();
    }

    public function esEmpresaReparaciones(int $usuarioId): bool
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*)
             FROM usuarios u INNER JOIN roles r ON r.id_rol = u.id_rol
             WHERE u.id_usuario = :id AND r.nombre = 'Empresa Reparaciones' AND u.estado_cuenta = 'activa'"
        );
        $stmt->execute([':id' => $usuarioId]);
        return (int) $stmt->fetchColumn() === 1;
    }

    public function actualizarComunidadActiva(int $usuarioId, ?int $comunidadId): bool
    {
        $consulta = $this->pdo->prepare(
            "SELECT u.id_comunidad, r.nombre AS rol
             FROM usuarios u INNER JOIN roles r ON r.id_rol = u.id_rol
             WHERE u.id_usuario = :usuario"
        );
        $consulta->execute([':usuario' => $usuarioId]);
        $usuario = $consulta->fetch();
        if (!$usuario || $usuario['rol'] !== 'Administrador de finca') {
            return false;
        }
        if (
            ($usuario['id_comunidad'] === null && $comunidadId === null)
            || (
                $usuario['id_comunidad'] !== null
                && $comunidadId !== null
                && (int) $usuario['id_comunidad'] === $comunidadId
            )
        ) {
            return true;
        }

        $stmt = $this->pdo->prepare(
            'UPDATE usuarios
             SET id_comunidad = :comunidad
             WHERE id_usuario = :usuario'
        );
        $stmt->execute([':comunidad' => $comunidadId, ':usuario' => $usuarioId]);
        return $stmt->rowCount() === 1;
    }

    public function vecinosPendientes(int $finca): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT u.id_usuario, u.nombre, u.apellidos, u.email FROM usuarios u JOIN roles r ON r.id_rol = u.id_rol
             WHERE r.nombre = 'Vecino' AND u.id_comunidad = :finca AND u.estado_cuenta = 'pendiente'"
        );
        $stmt->execute(['finca' => $finca]);
        return $stmt->fetchAll();
    }

    public function resolverVecino(int $id, int $finca, bool $aprobar): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE usuarios u JOIN roles r ON r.id_rol = u.id_rol SET u.estado_cuenta = :estado
             WHERE r.nombre = 'Vecino' AND u.id_usuario = :id AND u.id_comunidad = :finca AND u.estado_cuenta = 'pendiente'"
        );
        $stmt->execute(['id' => $id, 'finca' => $finca, 'estado' => $aprobar ? 'activa' : 'desactivada']);
    }

    public function cuentaActiva(int $id): bool
    {
        $stmt = $this->pdo->prepare("SELECT 1 FROM usuarios WHERE id_usuario = :id AND estado_cuenta = 'activa'");
        $stmt->execute([':id' => $id]);
        return (bool) $stmt->fetchColumn();
    }

    public function actualizarCuenta(int $id, string $rol, string $nombre, string $apellidos, string $email, string $estado, string $especialidad = ''): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE usuarios SET nombre = :nombre, apellidos = :apellidos, email = :email, estado_cuenta = :estado, especialidad = :especialidad
             WHERE id_usuario = :id AND id_rol = :rol'
        );
        $stmt->execute([
            ':id' => $id, ':rol' => $this->obtenerIdRol($rol), ':nombre' => $nombre,
            ':apellidos' => $apellidos, ':email' => $email, ':estado' => $estado, ':especialidad' => $especialidad ?: null,
        ]);
    }

    public function puedeDesactivar(int $id, string $rol): bool
    {
        if ($rol === 'Empresa Reparaciones') {
            $stmt = $this->pdo->prepare(
                "SELECT 1 FROM incidencias WHERE id_empresa = :id AND estado NOT IN ('Finalizada', 'Rechazada', 'Cancelada') LIMIT 1"
            );
        } else {
            $stmt = $this->pdo->prepare(
                "SELECT 1 FROM comunidades_administradores ca
                 WHERE ca.id_usuario = :id AND NOT EXISTS (
                     SELECT 1 FROM comunidades_administradores otro JOIN usuarios u ON u.id_usuario = otro.id_usuario
                     WHERE otro.id_comunidad = ca.id_comunidad AND otro.id_usuario <> ca.id_usuario AND u.estado_cuenta = 'activa'
                 ) LIMIT 1"
            );
        }
        $stmt->execute([':id' => $id]);
        return !$stmt->fetchColumn();
    }

    private function obtenerIdRol(string $nombre): int
    {
        $stmt = $this->pdo->prepare('SELECT id_rol FROM roles WHERE nombre = :nombre LIMIT 1');
        $stmt->execute([':nombre' => $nombre]);
        $id = $stmt->fetchColumn();
        if ($id === false) {
            throw new \RuntimeException('Falta el rol requerido en la base de datos.');
        }
        return (int) $id;
    }
}
