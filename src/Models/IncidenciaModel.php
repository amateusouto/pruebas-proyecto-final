<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

final class IncidenciaModel
{
    public function __construct(private PDO $pdo)
    {
    }

    public function listarFiltradas(array $filtros, ?string $rol, ?int $comunidadId): array
    {
        if ($rol !== 'Administrador' && $comunidadId === null) {
            return [];
        }

        $sql = "SELECT i.id_incidencia AS id, i.id_empresa, i.titulo, i.descripcion, i.id_espacio, i.motivo_cancelacion, i.prioridad AS prioridad_propuesta, i.prioridad_validada,
                       COALESCE(i.prioridad_validada, i.prioridad) AS prioridad, i.estado,
                       i.descripcion_empresa, i.presupuesto, i.tiempo_espera_dias,
                       DATE_FORMAT(i.fecha_creacion, '%d/%m/%Y %H:%i') AS fecha,
                       e.nombre AS espacio, c.nombre AS comunidad,
                       empresa.nombre AS empresa
                FROM incidencias i
                INNER JOIN espacios e ON e.id_espacio = i.id_espacio
                INNER JOIN comunidades c ON c.id_comunidad = e.id_comunidad
                LEFT JOIN usuarios empresa ON empresa.id_usuario = i.id_empresa
                WHERE 1 = 1";
        $params = [];
        if ($rol !== 'Administrador') {
            $sql .= ' AND e.id_comunidad = :comunidad';
            $params[':comunidad'] = $comunidadId;
        }
        if (isset($filtros['id'])) {
            $sql .= ' AND i.id_incidencia = :id';
            $params[':id'] = $filtros['id'];
        }
        if ($filtros['estado'] !== 'todas') {
            $sql .= ' AND i.estado = :estado';
            $params[':estado'] = $filtros['estado'];
        }
        if ($filtros['prioridad'] !== 'todas') {
            $sql .= ' AND COALESCE(i.prioridad_validada, i.prioridad) = :prioridad';
            $params[':prioridad'] = $filtros['prioridad'];
        }
        $sql .= ' ORDER BY i.fecha_creacion DESC, i.id_incidencia DESC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function listarDisponibles(string $busqueda): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT i.id_incidencia, i.titulo, c.ciudad,
                    COALESCE(i.prioridad_validada, i.prioridad) AS prioridad
             FROM incidencias i
             JOIN espacios e ON e.id_espacio = i.id_espacio
             JOIN comunidades c ON c.id_comunidad = e.id_comunidad
             WHERE i.id_empresa IS NULL AND i.estado = 'Pendiente'
               AND CONCAT_WS(' ', i.titulo, c.ciudad) LIKE :busqueda
             ORDER BY i.fecha_creacion DESC"
        );
        $stmt->execute([':busqueda' => '%' . $busqueda . '%']);
        return $stmt->fetchAll();
    }

    public function coger(int $id, int $empresa): bool
    {
        $stmt = $this->pdo->prepare(
            "UPDATE incidencias i
             JOIN espacios e ON e.id_espacio = i.id_espacio
             JOIN comunidades c ON c.id_comunidad = e.id_comunidad
             JOIN usuarios u ON u.id_usuario = :empresa AND u.estado_cuenta = 'activa'
             JOIN roles r ON r.id_rol = u.id_rol AND r.nombre = 'Empresa Reparaciones'
             SET i.id_empresa = u.id_usuario, i.estado = 'Asignada', i.fecha_asignacion = NOW()
             WHERE i.id_incidencia = :id AND i.id_empresa IS NULL AND i.estado = 'Pendiente'"
        );
        $stmt->execute([':id' => $id, ':empresa' => $empresa]);
        return $stmt->rowCount() === 1;
    }

    public function listarAsignadas(int $empresaId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT i.id_incidencia, i.titulo, i.descripcion, COALESCE(i.prioridad_validada, i.prioridad) AS prioridad, i.estado,
                    i.descripcion_empresa, i.presupuesto, i.tiempo_espera_dias,
                    DATE_FORMAT(i.fecha_creacion, '%d/%m/%Y %H:%i') AS fecha,
                    e.nombre AS espacio, c.nombre AS comunidad,
                    CONCAT(u.nombre, ' ', u.apellidos) AS reportado_por
             FROM incidencias i
             INNER JOIN espacios e ON e.id_espacio = i.id_espacio
             INNER JOIN comunidades c ON c.id_comunidad = e.id_comunidad
             INNER JOIN usuarios u ON u.id_usuario = i.id_usuario_reporta
             WHERE i.id_empresa = :empresa ORDER BY i.fecha_creacion DESC"
        );
        $stmt->execute([':empresa' => $empresaId]);
        return $stmt->fetchAll();
    }

    public function crear(
        string $titulo,
        string $descripcion,
        string $prioridad,
        int $usuarioId,
        int $espacioId
    ): void {
        $stmt = $this->pdo->prepare(
            "INSERT INTO incidencias (titulo, descripcion, prioridad, estado, id_usuario_reporta, id_espacio)
             VALUES (:titulo, :descripcion, :prioridad, 'Pendiente', :usuario, :espacio)"
        );
        $stmt->execute([
            ':titulo' => $titulo,
            ':descripcion' => $descripcion,
            ':prioridad' => $prioridad,
            ':usuario' => $usuarioId,
            ':espacio' => $espacioId,
        ]);
    }

    public function buscarParaAsignacion(int $incidenciaId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT e.id_comunidad, i.id_empresa, i.estado
             FROM incidencias i
             INNER JOIN espacios e ON e.id_espacio = i.id_espacio
             WHERE i.id_incidencia = :id'
        );
        $stmt->execute([':id' => $incidenciaId]);
        $incidencia = $stmt->fetch();
        return $incidencia ?: null;
    }

    public function asignarEmpresa(int $incidenciaId, ?int $empresaId, ?int $anterior): bool
    {
        $stmt = $this->pdo->prepare(
            "UPDATE incidencias
             SET id_empresa = :empresa,
                 estado = CASE WHEN :empresa_estado IS NULL THEN 'Pendiente' ELSE 'Asignada' END,
                 fecha_asignacion = CASE WHEN :empresa_fecha IS NULL THEN NULL ELSE NOW() END,
                 descripcion_empresa = NULL,
                 presupuesto = NULL,
                 tiempo_espera_dias = NULL,
                 respuesta_empresa_actualizada_en = NULL
             WHERE id_incidencia = :id AND estado NOT IN ('Finalizada', 'Cancelada') AND id_empresa <=> :anterior"
        );
        $stmt->execute([
            ':empresa' => $empresaId,
            ':empresa_estado' => $empresaId,
            ':empresa_fecha' => $empresaId,
            ':anterior' => $anterior,
            ':id' => $incidenciaId,
        ]);
        return $stmt->rowCount() === 1;
    }

    public function editar(int $id, array $datos, int $finca): bool
    {
        $sql = "UPDATE incidencias i JOIN espacios destino ON destino.id_espacio = :id_espacio
                JOIN espacios origen ON origen.id_espacio = i.id_espacio
                SET i.titulo = :titulo, i.descripcion = :descripcion, i.prioridad = :prioridad,
                    i.id_espacio = destino.id_espacio, i.prioridad_validada = NULL,
                    i.prioridad_validada_por = NULL, i.prioridad_validada_en = NULL
                WHERE i.id_incidencia = :id AND destino.id_comunidad = origen.id_comunidad
                  AND origen.id_comunidad = :finca AND i.estado NOT IN ('Cancelada', 'Finalizada')";
        $datos['id'] = $id;
        $datos['finca'] = $finca;
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($datos);
        return $stmt->rowCount() === 1;
    }

    public function cancelar(int $id, string $motivo, int $finca): bool
    {
        $sql = "UPDATE incidencias i JOIN espacios e ON e.id_espacio = i.id_espacio
                SET i.estado = 'Cancelada', i.motivo_cancelacion = :motivo
                WHERE i.id_incidencia = :id AND e.id_comunidad = :finca AND i.estado NOT IN ('Cancelada', 'Finalizada')";
        $datos = ['id' => $id, 'motivo' => $motivo, 'finca' => $finca];
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($datos);
        return $stmt->rowCount() === 1;
    }

    public function validarPrioridad(int $id, string $prioridad, int $usuarioId): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE incidencias i
             INNER JOIN espacios e ON e.id_espacio = i.id_espacio
             INNER JOIN comunidades_administradores ca
               ON ca.id_comunidad = e.id_comunidad AND ca.id_usuario = :gestor
             SET i.prioridad_validada = :prioridad,
                 i.prioridad_validada_por = :usuario,
                 i.prioridad_validada_en = NOW(6)
             WHERE i.id_incidencia = :id'
        );
        $stmt->execute([
            ':gestor' => $usuarioId,
            ':prioridad' => $prioridad,
            ':usuario' => $usuarioId,
            ':id' => $id,
        ]);
        return $stmt->rowCount() > 0;
    }

    public function actualizarRespuesta(
        int $incidenciaId,
        int $empresaId,
        string $estado,
        string $descripcion,
        float $presupuesto,
        int $espera
    ): bool {
        $stmt = $this->pdo->prepare(
            "UPDATE incidencias
             SET estado = :estado, descripcion_empresa = :descripcion, presupuesto = :presupuesto,
                 tiempo_espera_dias = :espera, respuesta_empresa_actualizada_en = NOW(),
                 fecha_cierre = CASE WHEN :cierre = 'Finalizada' THEN COALESCE(fecha_cierre, NOW()) ELSE NULL END
             WHERE id_incidencia = :id AND id_empresa = :empresa AND estado <> 'Cancelada'"
        );
        $stmt->execute([
            ':estado' => $estado,
            ':cierre' => $estado,
            ':descripcion' => $descripcion,
            ':presupuesto' => $presupuesto,
            ':espera' => $espera,
            ':id' => $incidenciaId,
            ':empresa' => $empresaId,
        ]);
        return $stmt->rowCount() > 0;
    }

    public function estaAsignadaA(int $incidenciaId, int $empresaId): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM incidencias
             WHERE id_incidencia = :id AND id_empresa = :empresa AND estado <> \'Cancelada\''
        );
        $stmt->execute([':id' => $incidenciaId, ':empresa' => $empresaId]);
        return (int) $stmt->fetchColumn() === 1;
    }
}
