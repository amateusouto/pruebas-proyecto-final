<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\EspacioModel;
use App\Models\ComunidadModel;
use App\Models\IncidenciaModel;
use App\Models\UsuarioModel;

final class IncidenciaController extends BaseController
{
    public function __construct(
        private IncidenciaModel $incidencias,
        UsuarioModel $usuarios,
        ComunidadModel $comunidades,
        private EspacioModel $espacios
    ) {
        parent::__construct($usuarios, $comunidades);
    }

    public function panel(array $consulta): array
    {
        $usuario = $this->exigirRol(['Administrador', 'Vecino', 'Administrador de finca']);
        $estados = ['Pendiente', 'Asignada', 'En Proceso', 'Finalizada', 'Rechazada', 'Cancelada'];
        $prioridades = ['Baja', 'Media', 'Alta', 'Urgente'];
        $estado = (string) ($consulta['estado'] ?? 'todas');
        $prioridad = (string) ($consulta['prioridad'] ?? 'todas');
        if ($estado !== 'todas' && !in_array($estado, $estados, true)) {
            $estado = 'todas';
        }
        if ($prioridad !== 'todas' && !in_array($prioridad, $prioridades, true)) {
            $prioridad = 'todas';
        }

        return [
            'usuario' => $usuario,
            'estado' => $estado,
            'prioridad' => $prioridad,
            'estados' => $estados,
            'prioridades' => $prioridades,
            'incidencias' => $this->incidencias->listarFiltradas(
                ['estado' => $estado, 'prioridad' => $prioridad],
                $usuario['rol'],
                $usuario['id_comunidad']
            ),
        ];
    }

    public function prepararFicha(array $consulta): array
    {
        $usuario = $this->exigirRol(['Administrador de finca']);
        $id = $this->idPositivo($consulta['id'] ?? null);
        $incidencias = $id === null ? [] : $this->incidencias->listarFiltradas(
            ['estado' => 'todas', 'prioridad' => 'todas', 'id' => $id],
            $usuario['rol'],
            $usuario['id_comunidad']
        );
        if (!$incidencias) {
            $this->volverA('panel-incidencias.php', 'No se encontró la incidencia.');
        }
        return [
            'usuario' => $usuario,
            'incidencia' => $incidencias[0],
            'prioridades' => ['Baja', 'Media', 'Alta', 'Urgente'],
            'zonasEdicion' => $this->espacios->listarParaIncidencia($usuario['id_comunidad']),
            'empresas' => $this->usuarios->listarEmpresasReparaciones(),
        ];
    }

    public function prepararNueva(): array
    {
        $usuario = $this->exigirRol(['Administrador', 'Vecino', 'Administrador de finca']);
        return [
            'usuario' => $usuario,
            'espacios' => $this->espacios->listarParaIncidencia(
                $usuario['rol'] === 'Administrador' ? null : $usuario['id_comunidad']
            ),
        ];
    }

    public function prepararPanelEmpresa(array $consulta = []): array
    {
        $usuario = $this->exigirRol(['Empresa Reparaciones']);
        return [
            'usuario' => $usuario,
            'incidencias' => $this->incidencias->listarAsignadas($usuario['id_usuario']),
            'disponibles' => $this->incidencias->listarDisponibles(trim((string) ($consulta['buscar'] ?? ''))),
        ];
    }

    public function coger(array $entrada): void
    {
        $usuario = $this->exigirRol(['Empresa Reparaciones']);
        $id = $this->idPositivo($entrada['id_incidencia'] ?? null);
        if ($id === null || !$this->incidencias->coger($id, $usuario['id_usuario'])) {
            $this->volverA('panel-empresa.php', 'La incidencia ya no está disponible.');
        }
        $this->volverA('panel-empresa.php', 'Incidencia cogida correctamente.', 'success');
    }

    public function crear(array $entrada): void
    {
        $usuario = $this->exigirRol(['Administrador', 'Vecino', 'Administrador de finca']);
        $titulo = trim((string) ($entrada['titulo'] ?? ''));
        $descripcion = trim((string) ($entrada['descripcion'] ?? ''));
        $prioridad = (string) ($entrada['prioridad'] ?? 'Media');
        $espacioId = $this->idPositivo($entrada['id_espacio'] ?? null);
        if (
            mb_strlen($titulo) < 5 || mb_strlen($titulo) > 150
            || $descripcion === '' || $espacioId === null
        ) {
            $this->volverA(
                'nueva-incidencia.php',
                'Completa el título (mínimo 5 caracteres), la descripción y la zona.'
            );
        }
        $comunidadId = $this->espacios->obtenerComunidadId($espacioId);
        if (
            $comunidadId === null
            || (
                $usuario['rol'] !== 'Administrador'
                && $comunidadId !== $usuario['id_comunidad']
            )
            || (
                $usuario['rol'] === 'Administrador de finca'
                && !$this->comunidades->perteneceAAdministrador($comunidadId, $usuario['id_usuario'])
            )
        ) {
            $this->volverA('nueva-incidencia.php', 'La zona seleccionada no pertenece a tu finca.');
        }
        if (!in_array($prioridad, ['Baja', 'Media', 'Alta', 'Urgente'], true)) {
            $prioridad = 'Media';
        }

        $this->incidencias->crear(
            $titulo,
            $descripcion,
            $prioridad,
            $usuario['id_usuario'],
            $espacioId
        );
        $this->volverA('panel-incidencias.php', 'Incidencia registrada correctamente.', 'success');
    }

    public function asignarEmpresa(array $entrada): void
    {
        $usuario = $this->exigirRol(['Administrador de finca']);
        $incidenciaId = $this->idPositivo($entrada['id_incidencia'] ?? null);
        $empresaRaw = (string) ($entrada['id_empresa'] ?? '');
        $empresaId = $empresaRaw === '' ? null : $this->idPositivo($empresaRaw);
        if ($incidenciaId === null || ($empresaRaw !== '' && $empresaId === null)) {
            $this->volverA('panel-incidencias.php', 'Selecciona una incidencia y una empresa válidas.');
        }

        $incidencia = $this->incidencias->buscarParaAsignacion($incidenciaId);
        if (
            !$incidencia
            || ($usuario['rol'] === 'Administrador de finca'
                && (int) $incidencia['id_comunidad'] !== $usuario['id_comunidad']
                && !$this->comunidades->perteneceAAdministrador(
                        (int) $incidencia['id_comunidad'],
                        $usuario['id_usuario']
                    ))
        ) {
            $this->volverA('panel-incidencias.php', 'No puedes modificar esa incidencia.');
        }
        if ($empresaId !== null && !$this->usuarios->esEmpresaReparaciones($empresaId)) {
            $this->volverA('panel-incidencias.php', 'La cuenta seleccionada no es una empresa válida.');
        }

        $empresaActual = $incidencia['id_empresa'] === null
            ? null
            : (int) $incidencia['id_empresa'];
        if ($empresaActual !== $empresaId && !$this->incidencias->asignarEmpresa($incidenciaId, $empresaId, $empresaActual)) {
            $this->volverA('panel-incidencias.php', 'La incidencia cambió. Revisa la asignación actual.');
        }
        $this->volverA('panel-incidencias.php', 'Asignación actualizada.', 'success');
    }

    private function avisoEditable(array $entrada): array
    {
        $usuario = $this->exigirRol(['Administrador de finca']);
        $id = $this->idPositivo($entrada['id_incidencia'] ?? null);
        $aviso = $id === null ? null : $this->incidencias->buscarParaAsignacion($id);
        if (!$aviso || (int) $aviso['id_comunidad'] !== $usuario['id_comunidad']
            || in_array($aviso['estado'], ['Finalizada', 'Cancelada'], true)) {
            $this->volverA('panel-incidencias.php', 'No puedes modificar la incidencia.');
        }
        return [$id, $usuario['id_comunidad']];
    }

    public function editar(array $entrada): void
    {
        [$id, $finca] = $this->avisoEditable($entrada);
        $zona = $this->idPositivo($entrada['id_espacio'] ?? null);
        $titulo = trim((string) ($entrada['titulo'] ?? ''));
        $descripcion = trim((string) ($entrada['descripcion'] ?? ''));
        $prioridad = (string) ($entrada['prioridad'] ?? '');
        if ($zona === null || $this->espacios->obtenerComunidadId($zona) !== $finca
            || mb_strlen($titulo) < 5 || mb_strlen($titulo) > 150 || $descripcion === ''
            || !in_array($prioridad, ['Baja', 'Media', 'Alta', 'Urgente'], true)) {
            $this->volverA('panel-incidencias.php', 'Revisa los datos de la incidencia.');
        }
        $guardada = $this->incidencias->editar($id, [
            'id_espacio' => $zona, 'titulo' => $titulo, 'descripcion' => $descripcion, 'prioridad' => $prioridad,
        ], $finca);
        $this->volverA('panel-incidencias.php', $guardada ? 'Incidencia actualizada.' : 'No se aplicaron cambios.', $guardada ? 'success' : 'error');
    }

    public function cancelar(array $entrada): void
    {
        [$id, $finca] = $this->avisoEditable($entrada);
        $motivo = trim((string) ($entrada['motivo'] ?? ''));
        if ($motivo === '' || mb_strlen($motivo) > 500) {
            $this->volverA('panel-incidencias.php', 'Indica el motivo de cancelación.');
        }
        $guardada = $this->incidencias->cancelar($id, $motivo, $finca);
        $this->volverA('panel-incidencias.php', $guardada ? 'Incidencia cancelada.' : 'La incidencia cambió.', $guardada ? 'success' : 'error');
    }

    public function validarPrioridad(array $entrada): void
    {
        $usuario = $this->exigirRol(['Administrador de finca']);
        $id = $this->idPositivo($entrada['id_incidencia'] ?? null);
        $prioridad = $entrada['prioridad'] ?? null;
        if ($id === null || !in_array($prioridad, ['Baja', 'Media', 'Alta', 'Urgente'], true)) {
            $this->volverA('panel-incidencias.php', 'Selecciona una prioridad y una incidencia válidas.');
        }

        if (!$this->incidencias->validarPrioridad(
            $id,
            $prioridad,
            $usuario['id_usuario']
        )) {
            $this->volverA('panel-incidencias.php', 'No puedes validar la prioridad de esa incidencia.');
        }
        $this->volverA('panel-incidencias.php', 'Prioridad validada.', 'success');
    }

    public function responder(array $entrada): void
    {
        $usuario = $this->exigirRol(['Empresa Reparaciones']);
        $incidenciaId = $this->idPositivo($entrada['id_incidencia'] ?? null);
        $estado = (string) ($entrada['estado'] ?? '');
        $descripcion = trim((string) ($entrada['descripcion_empresa'] ?? ''));
        $presupuesto = filter_var($entrada['presupuesto'] ?? null, FILTER_VALIDATE_FLOAT);
        $espera = filter_var($entrada['tiempo_espera_dias'] ?? null, FILTER_VALIDATE_INT);
        if (
            $incidenciaId === null
            || !in_array($estado, ['Asignada', 'En Proceso', 'Finalizada', 'Rechazada'], true)
            || $descripcion === '' || mb_strlen($descripcion) > 5000
            || $presupuesto === false || $presupuesto < 0 || $presupuesto > 99999999.99
            || $espera === false || $espera < 0 || $espera > 36500
        ) {
            $this->volverA(
                'panel-empresa.php',
                'Completa el estado, el plan, el presupuesto y el plazo estimado.'
            );
        }

        $aviso = $this->incidencias->buscarParaAsignacion($incidenciaId);
        if (!$aviso || $aviso['estado'] === 'Cancelada') {
            $this->volverA('panel-empresa.php', 'La incidencia está cancelada o ya no existe.');
        }

        $actualizada = $this->incidencias->actualizarRespuesta(
            $incidenciaId,
            $usuario['id_usuario'],
            $estado,
            $descripcion,
            (float) $presupuesto,
            (int) $espera
        );
        if (!$actualizada && !$this->incidencias->estaAsignadaA($incidenciaId, $usuario['id_usuario'])) {
            $this->volverA('panel-empresa.php', 'La incidencia no está asignada a tu empresa.');
        }
        $this->volverA('panel-empresa.php', 'Respuesta guardada correctamente.', 'success');
    }
}
