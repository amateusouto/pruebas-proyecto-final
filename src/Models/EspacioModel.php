<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

final class EspacioModel
{
    public function __construct(private PDO $pdo)
    {
    }

    public function listarParaGestion(?array $comunidadesIds = null): array
    {
        $sql = 'SELECT e.id_espacio, e.nombre, e.tipo, c.nombre AS finca
                FROM espacios e INNER JOIN comunidades c ON c.id_comunidad = e.id_comunidad';
        $params = [];
        if ($comunidadesIds !== null) {
            $comunidadesIds = array_values(array_unique(array_map('intval', $comunidadesIds)));
            if (!$comunidadesIds) {
                return [];
            }
            $marcadores = [];
            foreach ($comunidadesIds as $indice => $comunidadId) {
                $marcador = ':comunidad' . $indice;
                $marcadores[] = $marcador;
                $params[$marcador] = $comunidadId;
            }
            $sql .= ' WHERE e.id_comunidad IN (' . implode(', ', $marcadores) . ')';
        }
        $sql .= ' ORDER BY c.nombre, e.nombre';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function listarParaIncidencia(?int $comunidadId): array
    {
        $sql = 'SELECT e.id_espacio, e.nombre, c.nombre AS comunidad
                FROM espacios e
                INNER JOIN comunidades c ON c.id_comunidad = e.id_comunidad';
        if ($comunidadId !== null) {
            $sql .= ' WHERE e.id_comunidad = :comunidad';
        }
        $sql .= ' ORDER BY c.nombre, e.nombre';
        $stmt = $this->pdo->prepare($sql);
        if ($comunidadId !== null) {
            $stmt->bindValue(':comunidad', $comunidadId, PDO::PARAM_INT);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function obtenerComunidadId(int $espacioId): ?int
    {
        $stmt = $this->pdo->prepare(
            'SELECT id_comunidad FROM espacios WHERE id_espacio = :id'
        );
        $stmt->execute([':id' => $espacioId]);
        $id = $stmt->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    public function crear(string $nombre, ?string $tipo, int $comunidadId): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO espacios (nombre, tipo, id_comunidad)
             VALUES (:nombre, :tipo, :comunidad)'
        );
        $stmt->execute([
            ':nombre' => $nombre,
            ':tipo' => $tipo,
            ':comunidad' => $comunidadId,
        ]);
    }
}
