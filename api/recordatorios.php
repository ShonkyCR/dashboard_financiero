<?php
/**
 * api/recordatorios.php
 * Procesa altas, ediciones, cambios de estado (pendiente/hecho) y eliminaciones
 * del módulo de Recordatorios.
 */

declare(strict_types=1);

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$modoJson = (string) ($_POST['modo'] ?? '') === 'json';
$usuario = $modoJson ? requerirLoginApiJson() : requerirLoginApiForm();

$pdo = conectarDB();
asegurarTablaRecordatorios($pdo);

$accion = (string) ($_POST['accion'] ?? '');

function volverRecordatorios(string $ok = '', string $error = '', string $filtro = ''): never
{
    $params = ['p' => 'recordatorios'];
    if ($ok !== '') {
        $params['ok'] = $ok;
    }
    if ($error !== '') {
        $params['error'] = $error;
    }
    if ($filtro !== '' && $filtro !== 'todos') {
        $params['estado'] = $filtro;
    }
    header('Location: ../modulo.php?' . http_build_query($params));
    exit;
}

function responderRecordatorioJson(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    if ($accion === 'crear') {
        $titulo = trim((string) ($_POST['titulo'] ?? ''));
        if ($titulo === '') {
            volverRecordatorios('', 'Escribe una nota o recordatorio antes de guardar.');
        }

        insertarRecordatorio($pdo, [
            'titulo'       => $titulo,
            'notas'        => trim((string) ($_POST['notas'] ?? '')),
            'fecha_limite' => trim((string) ($_POST['fecha_limite'] ?? '')),
            'estado'       => (string) ($_POST['estado'] ?? 'pendiente'),
            'creado_por'   => $usuario['nombre'] ?? null,
        ]);

        volverRecordatorios('Recordatorio guardado.');
    }

    if ($accion === 'editar') {
        $id = (int) ($_POST['id'] ?? 0);
        $titulo = trim((string) ($_POST['titulo'] ?? ''));
        if ($id <= 0 || $titulo === '') {
            volverRecordatorios('', 'Revisa los datos del recordatorio.');
        }

        actualizarRecordatorio($pdo, $id, [
            'titulo'       => $titulo,
            'notas'        => trim((string) ($_POST['notas'] ?? '')),
            'fecha_limite' => trim((string) ($_POST['fecha_limite'] ?? '')),
            'estado'       => (string) ($_POST['estado'] ?? 'pendiente'),
        ]);

        volverRecordatorios('Recordatorio actualizado.');
    }

    if ($accion === 'cambiar_estado') {
        $id = (int) ($_POST['id'] ?? 0);
        $estado = (string) ($_POST['estado'] ?? '');

        if ($id <= 0 || !in_array($estado, ['pendiente', 'hecho'], true)) {
            if ($modoJson) {
                responderRecordatorioJson(['ok' => false, 'mensaje' => 'Datos de estado no válidos.'], 400);
            }
            volverRecordatorios('', 'Datos de estado no válidos.');
        }

        cambiarEstadoRecordatorio($pdo, $id, $estado);

        if ($modoJson) {
            $todos = obtenerRecordatorios($pdo, 'todos');
            $resumen = resumenRecordatorios($todos);
            responderRecordatorioJson([
                'ok'      => true,
                'id'      => $id,
                'estado'  => $estado,
                'resumen' => $resumen,
                'mensaje' => $estado === 'hecho' ? 'Marcado como hecho.' : 'Marcado como pendiente.',
            ]);
        }

        volverRecordatorios($estado === 'hecho' ? 'Recordatorio marcado como hecho.' : 'Recordatorio reabierto como pendiente.');
    }

    if ($accion === 'eliminar') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            eliminarRecordatorio($pdo, $id);
        }
        volverRecordatorios('Recordatorio eliminado.');
    }

    if ($modoJson) {
        responderRecordatorioJson(['ok' => false, 'mensaje' => 'Acción no reconocida.'], 400);
    }
    volverRecordatorios('', 'Acción no reconocida.');
} catch (Throwable $e) {
    if ($modoJson) {
        responderRecordatorioJson(['ok' => false, 'mensaje' => 'Ocurrió un error al procesar el recordatorio.'], 500);
    }
    volverRecordatorios('', 'Ocurrió un error al procesar el recordatorio.');
}
