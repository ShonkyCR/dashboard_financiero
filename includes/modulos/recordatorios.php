<?php
/**
 * includes/modulos/recordatorios.php
 * Módulo de Recordatorios y notas rápidas de la empresa.
 * Requiere $pdo (de modulo.php). Deja el HTML listo en $contenidoModulo.
 */

declare(strict_types=1);

$todosRecordatorios = obtenerRecordatorios($pdo, 'todos');
$resumen = resumenRecordatorios($todosRecordatorios);

$filtroEstado = (string) ($_GET['estado'] ?? 'todos');
if (!in_array($filtroEstado, ['todos', 'pendiente', 'hecho'], true)) {
    $filtroEstado = 'todos';
}

$hoy = date('Y-m-d');
$limiteProximo = date('Y-m-d', strtotime('+7 days'));

ob_start();
?>
<div class="flex items-start justify-between flex-wrap gap-3 mb-6">
    <div class="min-w-0">
        <p class="etiqueta-mono">Agenda operativa</p>
        <h2 class="font-display text-xl font-semibold mt-1">Recordatorios de la empresa</h2>
        <p class="text-xs mt-1" style="color:var(--color-ink-soft)">
            Notas rápidas sobre permisos, pagos, renovaciones o tareas pendientes por hacer.
        </p>
    </div>
</div>

<!-- Tarjetas resumen -->
<div class="grid grid-cols-3 gap-3 md:gap-4 mb-6">
    <div class="tarjeta tarjeta-cifra">
        <p class="etiqueta">Pendientes</p>
        <p id="kpi-rec-pendientes" class="valor" style="font-size:1.6rem"><?= $resumen['pendientes'] ?></p>
    </div>
    <div class="tarjeta tarjeta-cifra gastos">
        <p class="etiqueta">Próximos / vencidos</p>
        <p id="kpi-rec-proximos" class="valor" style="font-size:1.6rem"><?= $resumen['proximos'] ?></p>
    </div>
    <div class="tarjeta tarjeta-cifra ingresos">
        <p class="etiqueta">Hechos</p>
        <p id="kpi-rec-hechos" class="valor" style="font-size:1.6rem"><?= $resumen['hechos'] ?></p>
    </div>
</div>

<!-- Formulario de nota rápida -->
<div class="tarjeta mb-6" style="padding:1.25rem">
    <p class="etiqueta-mono font-mono text-xs uppercase mb-3" style="color:var(--color-gold)">+ Nueva nota rápida</p>
    <form method="post" action="api/recordatorios.php" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
        <input type="hidden" name="accion" value="crear">

        <div class="md:col-span-5">
            <label class="text-xs font-semibold block mb-1" for="nuevo-titulo-rec">Recordatorio o tarea pendiente *</label>
            <input type="text" name="titulo" id="nuevo-titulo-rec" required maxlength="180"
                   placeholder="Ej: Renovar los permisos municipales"
                   class="campo-claro">
        </div>

        <div class="md:col-span-3">
            <label class="text-xs font-semibold block mb-1" for="nueva-fecha-rec">Fecha (opcional)</label>
            <input type="date" name="fecha_limite" id="nueva-fecha-rec" class="campo-claro font-mono">
        </div>

        <div class="md:col-span-2">
            <label class="text-xs font-semibold block mb-1" for="nuevo-estado-rec">Estado</label>
            <select name="estado" id="nuevo-estado-rec" class="campo-claro">
                <option value="pendiente" selected>Pendiente</option>
                <option value="hecho">Hecho</option>
            </select>
        </div>

        <div class="md:col-span-2">
            <button type="submit" class="w-full btn-modal-confirmar py-2.5">
                + Guardar
            </button>
        </div>

        <div class="md:col-span-12">
            <input type="text" name="notas" id="nuevas-notas-rec" maxlength="500"
                   placeholder="Nota adicional opcional (ej: llevar comprobante y copia de licencia)"
                   class="campo-claro text-xs">
        </div>
    </form>
</div>

<!-- Filtros de vista -->
<div class="flex items-center justify-between flex-wrap gap-3 mb-4">
    <div class="flex items-center gap-2 flex-wrap" role="tablist" aria-label="Filtrar recordatorios">
        <button type="button" onclick="filtrarRecordatorios('todos')" id="filtro-btn-todos"
                class="px-4 py-1.5 rounded-full text-xs font-semibold border transition-all"
                style="cursor:pointer;">
            Todos (<span id="count-rec-todos"><?= $resumen['total'] ?></span>)
        </button>
        <button type="button" onclick="filtrarRecordatorios('pendiente')" id="filtro-btn-pendiente"
                class="px-4 py-1.5 rounded-full text-xs font-semibold border transition-all"
                style="cursor:pointer;">
            Pendientes (<span id="count-rec-pendiente"><?= $resumen['pendientes'] ?></span>)
        </button>
        <button type="button" onclick="filtrarRecordatorios('hecho')" id="filtro-btn-hecho"
                class="px-4 py-1.5 rounded-full text-xs font-semibold border transition-all"
                style="cursor:pointer;">
            Hechos (<span id="count-rec-hecho"><?= $resumen['hechos'] ?></span>)
        </button>
    </div>
    <p class="text-xs" style="color:var(--color-ink-soft)">
        Marca la casilla cuando completes una tarea para pasarla a <strong>Hecho</strong>.
    </p>
</div>

<!-- Lista de recordatorios -->
<div class="overflow-x-auto rounded-xl" style="border:1px solid var(--color-line)">
    <table class="tabla-modulo" id="tabla-recordatorios">
        <thead>
            <tr>
                <th style="width:46px;" class="text-center">Casilla</th>
                <th>Recordatorio / Nota</th>
                <th>Fecha</th>
                <th>Estado</th>
                <th class="text-right">Acciones</th>
            </tr>
        </thead>
        <tbody id="tbody-recordatorios">
            <?php if (empty($todosRecordatorios)): ?>
                <tr id="fila-vacia-recordatorios">
                    <td colspan="5" class="text-center py-8" style="color:var(--color-ink-soft)">
                        No hay recordatorios anotados todavía. Escribe tu primera nota rápida arriba.
                    </td>
                </tr>
            <?php else: foreach ($todosRecordatorios as $r): ?>
                <?php
                    $esHecho = $r['estado'] === 'hecho';
                    $fecha = (string) ($r['fecha_limite'] ?? '');
                    $fechaFormateada = $fecha !== '' ? formatearFechaRecordatorioEs($fecha) : '';

                    $avisoFecha = '';
                    $claseAviso = '';
                    if (!$esHecho && $fecha !== '') {
                        if ($fecha < $hoy) {
                            $avisoFecha = 'Vencido';
                            $claseAviso = 'badge-gasto';
                        } elseif ($fecha === $hoy) {
                            $avisoFecha = 'Hoy';
                            $claseAviso = 'badge-pendiente';
                        } elseif ($fecha <= $limiteProximo) {
                            $diasRest = (int) round((strtotime($fecha) - strtotime($hoy)) / 86400);
                            $avisoFecha = 'En ' . $diasRest . ' día' . ($diasRest === 1 ? '' : 's');
                            $claseAviso = 'badge-pendiente';
                        }
                    }
                ?>
                <tr class="fila-recordatorio <?= $esHecho ? 'fila-inactiva' : '' ?>"
                    data-id="<?= (int) $r['id'] ?>"
                    data-estado="<?= htmlspecialchars($r['estado']) ?>"
                    data-fecha="<?= htmlspecialchars($fecha) ?>">
                    <td class="text-center">
                        <input type="checkbox"
                               class="w-4 h-4 cursor-pointer accent-emerald-600"
                               <?= $esHecho ? 'checked' : '' ?>
                               aria-label="Marcar como <?= $esHecho ? 'pendiente' : 'hecho' ?>"
                               onchange="alternarEstadoRecordatorio(<?= (int) $r['id'] ?>, this)">
                    </td>
                    <td>
                        <div class="titulo-recordatorio font-medium <?= $esHecho ? 'line-through' : '' ?>" style="color:var(--color-ink)">
                            <?= htmlspecialchars($r['titulo']) ?>
                        </div>
                        <?php if (!empty($r['notas'])): ?>
                            <div class="text-xs mt-0.5" style="color:var(--color-ink-soft)">
                                <?= htmlspecialchars($r['notas']) ?>
                            </div>
                        <?php endif; ?>
                    </td>
                    <td class="whitespace-nowrap">
                        <?php if ($fechaFormateada !== ''): ?>
                            <span class="font-mono text-xs"><?= htmlspecialchars($fechaFormateada) ?></span>
                            <?php if ($avisoFecha !== ''): ?>
                                <span class="aviso-fecha-rec badge-tipo <?= $claseAviso ?> ml-1"><?= htmlspecialchars($avisoFecha) ?></span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="text-xs" style="color:var(--color-ink-soft)">Sin fecha</span>
                        <?php endif; ?>
                    </td>
                    <td class="whitespace-nowrap">
                        <button type="button"
                                onclick="clicBadgeEstadoRecordatorio(<?= (int) $r['id'] ?>)"
                                class="badge-estado-rec badge-select <?= $esHecho ? 'badge-pagada' : 'badge-pendiente' ?>"
                                title="Clic para cambiar entre Pendiente y Hecho">
                            <?= $esHecho ? '✓ Hecho' : '⏳ Pendiente' ?>
                        </button>
                    </td>
                    <td class="whitespace-nowrap text-right">
                        <button type="button" class="btn-editar"
                                onclick='abrirModalRecordatorio(<?= json_encode($r, JSON_HEX_APOS | JSON_HEX_TAG) ?>)'>
                            Editar
                        </button>
                        <form method="post" action="api/recordatorios.php" class="inline"
                              onsubmit="return confirm('¿Eliminar este recordatorio?');">
                            <input type="hidden" name="accion" value="eliminar">
                            <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                            <button type="submit" class="btn-eliminar" title="Eliminar">✕</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<!-- Modal Editar Recordatorio -->
<div id="fondo-modal-recordatorio" class="fondo-modal fixed inset-0 oculto z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="titulo-modal-recordatorio">
    <div class="fondo-modal-backdrop" onclick="cerrarModalRecordatorio()"></div>
    <div class="modal-tarjeta w-full max-w-md">
        <div class="modal-header flex items-center justify-between px-6 py-4 border-b" style="border-color:var(--color-line); background:var(--color-paper-card);">
            <h3 id="titulo-modal-recordatorio" class="font-display text-lg font-semibold">Editar recordatorio</h3>
            <button type="button" onclick="cerrarModalRecordatorio()" class="modal-close text-2xl leading-none px-3 py-1 -mr-2" style="color:var(--color-ink-soft); line-height:1;" aria-label="Cerrar">&times;</button>
        </div>
        <div class="modal-body p-6">
            <form method="post" action="api/recordatorios.php" id="form-editar-recordatorio">
                <input type="hidden" name="accion" value="editar">
                <input type="hidden" name="id" id="edit-rec-id" value="">

                <div class="mb-3">
                    <label class="text-sm font-medium block mb-1" for="edit-rec-titulo">Recordatorio o tarea *</label>
                    <input type="text" name="titulo" id="edit-rec-titulo" required maxlength="180" class="campo-claro">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-3">
                    <div>
                        <label class="text-sm font-medium block mb-1" for="edit-rec-fecha">Fecha (opcional)</label>
                        <input type="date" name="fecha_limite" id="edit-rec-fecha" class="campo-claro font-mono">
                    </div>
                    <div>
                        <label class="text-sm font-medium block mb-1" for="edit-rec-estado">Estado</label>
                        <select name="estado" id="edit-rec-estado" class="campo-claro">
                            <option value="pendiente">Pendiente</option>
                            <option value="hecho">Hecho</option>
                        </select>
                    </div>
                </div>

                <div class="mb-5">
                    <label class="text-sm font-medium block mb-1" for="edit-rec-notas">Notas adicionales (opcional)</label>
                    <textarea name="notas" id="edit-rec-notas" rows="3" maxlength="500" class="campo-claro"></textarea>
                </div>

                <div class="flex items-center justify-end gap-2">
                    <button type="button" onclick="cerrarModalRecordatorio()" class="btn-modal-cancelar">Cancelar</button>
                    <button type="submit" class="btn-modal-confirmar">Guardar cambios</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
let filtroActualRec = <?= json_encode($filtroEstado) ?>;

function aplicarEstilosFiltroRec() {
    ['todos', 'pendiente', 'hecho'].forEach(clave => {
        const btn = document.getElementById('filtro-btn-' + clave);
        if (!btn) return;
        if (clave === filtroActualRec) {
            btn.style.background = 'var(--color-ink)';
            btn.style.color = 'var(--color-paper)';
            btn.style.borderColor = 'var(--color-ink)';
        } else {
            btn.style.background = 'var(--color-paper-card)';
            btn.style.color = 'var(--color-ink)';
            btn.style.borderColor = 'var(--color-line)';
        }
    });
}

function filtrarRecordatorios(filtro) {
    filtroActualRec = filtro;
    aplicarEstilosFiltroRec();

    const filas = document.querySelectorAll('#tbody-recordatorios .fila-recordatorio');
    let visibles = 0;

    filas.forEach(tr => {
        const est = tr.getAttribute('data-estado');
        const mostrar = (filtro === 'todos' || est === filtro);
        tr.style.display = mostrar ? '' : 'none';
        if (mostrar) visibles++;
    });

    const tbody = document.getElementById('tbody-recordatorios');
    let filaVaciaFiltro = document.getElementById('fila-vacia-filtro-rec');
    if (filas.length > 0 && visibles === 0) {
        if (!filaVaciaFiltro) {
            filaVaciaFiltro = document.createElement('tr');
            filaVaciaFiltro.id = 'fila-vacia-filtro-rec';
            filaVaciaFiltro.innerHTML = '<td colspan="5" class="text-center py-6" style="color:var(--color-ink-soft)">No hay recordatorios en esta vista.</td>';
            tbody.appendChild(filaVaciaFiltro);
        }
        filaVaciaFiltro.style.display = '';
    } else if (filaVaciaFiltro) {
        filaVaciaFiltro.style.display = 'none';
    }
}

function actualizarContadoresUI(resumen) {
    if (!resumen) return;
    const setTxt = (id, val) => {
        const el = document.getElementById(id);
        if (el) el.textContent = String(val);
    };
    setTxt('kpi-rec-pendientes', resumen.pendientes);
    setTxt('kpi-rec-proximos', resumen.proximos);
    setTxt('kpi-rec-hechos', resumen.hechos);
    setTxt('count-rec-todos', resumen.total);
    setTxt('count-rec-pendiente', resumen.pendientes);
    setTxt('count-rec-hecho', resumen.hechos);

    const badgeSidebar = document.getElementById('sidebar-badge-recordatorios');
    if (badgeSidebar) {
        if (resumen.pendientes > 0) {
            badgeSidebar.textContent = String(resumen.pendientes);
            badgeSidebar.style.display = '';
        } else {
            badgeSidebar.style.display = 'none';
        }
    }
}

async function alternarEstadoRecordatorio(id, checkbox) {
    const tr = checkbox.closest('tr');
    const nuevoEstado = checkbox.checked ? 'hecho' : 'pendiente';
    const estadoAnterior = nuevoEstado === 'hecho' ? 'pendiente' : 'hecho';

    try {
        const datos = new FormData();
        datos.append('accion', 'cambiar_estado');
        datos.append('modo', 'json');
        datos.append('id', String(id));
        datos.append('estado', nuevoEstado);

        const resp = await fetch('api/recordatorios.php', { method: 'POST', body: datos });
        const json = await resp.json();

        if (!resp.ok || !json.ok) {
            checkbox.checked = (estadoAnterior === 'hecho');
            if (typeof mostrarToast === 'function') {
                mostrarToast(json.mensaje || 'No se pudo actualizar el recordatorio.');
            } else {
                alert(json.mensaje || 'No se pudo actualizar el recordatorio.');
            }
            return;
        }

        if (tr) {
            tr.setAttribute('data-estado', nuevoEstado);
            tr.classList.toggle('fila-inactiva', nuevoEstado === 'hecho');

            const tituloEl = tr.querySelector('.titulo-recordatorio');
            if (tituloEl) tituloEl.classList.toggle('line-through', nuevoEstado === 'hecho');

            const badgeBtn = tr.querySelector('.badge-estado-rec');
            if (badgeBtn) {
                badgeBtn.classList.remove('badge-pagada', 'badge-pendiente');
                badgeBtn.classList.add(nuevoEstado === 'hecho' ? 'badge-pagada' : 'badge-pendiente');
                badgeBtn.textContent = nuevoEstado === 'hecho' ? '✓ Hecho' : '⏳ Pendiente';
            }

            const avisoFecha = tr.querySelector('.aviso-fecha-rec');
            if (avisoFecha) {
                avisoFecha.style.display = nuevoEstado === 'hecho' ? 'none' : '';
            }
        }

        actualizarContadoresUI(json.resumen);
        filtrarRecordatorios(filtroActualRec);

        if (typeof mostrarToast === 'function') {
            mostrarToast(json.mensaje || 'Estado actualizado.');
        }
    } catch (err) {
        checkbox.checked = (estadoAnterior === 'hecho');
        alert('Error de conexión al actualizar el recordatorio.');
    }
}

function clicBadgeEstadoRecordatorio(id) {
    const tr = document.querySelector('#tbody-recordatorios tr[data-id="' + id + '"]');
    if (!tr) return;
    const checkbox = tr.querySelector('input[type="checkbox"]');
    if (!checkbox) return;
    checkbox.checked = !checkbox.checked;
    alternarEstadoRecordatorio(id, checkbox);
}

function abrirModalRecordatorio(rec) {
    const fondo = document.getElementById('fondo-modal-recordatorio');
    if (!fondo || !rec) return;

    document.getElementById('edit-rec-id').value = rec.id || '';
    document.getElementById('edit-rec-titulo').value = rec.titulo || '';
    document.getElementById('edit-rec-fecha').value = rec.fecha_limite || '';
    document.getElementById('edit-rec-estado').value = rec.estado || 'pendiente';
    document.getElementById('edit-rec-notas').value = rec.notas || '';

    fondo.classList.remove('oculto');
}

function cerrarModalRecordatorio() {
    const fondo = document.getElementById('fondo-modal-recordatorio');
    if (fondo) fondo.classList.add('oculto');
    if (typeof ocultarCarga === 'function') ocultarCarga();
}

document.addEventListener('DOMContentLoaded', () => {
    filtrarRecordatorios(filtroActualRec);
});
</script>
<?php
$contenidoModulo = ob_get_clean();
