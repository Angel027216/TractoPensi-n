<?php
class LineaController
{
    private LineaModel $modelo;

    public function __construct(LineaModel $modelo)
    {
        $this->modelo = $modelo;
    }

    public function procesar(string $accion, array $datos): array
    {
        $nombre = preg_replace('/\s+/u', ' ', trim((string) ($datos['nom_linea'] ?? ''))) ?? trim((string) ($datos['nom_linea'] ?? ''));
        $id = (int) ($datos['id_linea'] ?? 0);

        if ($accion === 'eliminar' && $id > 0) {
            if ($this->modelo->contarCamiones($id) > 0) {
                return ['tipo' => 'danger', 'mensaje' => 'No se puede eliminar una línea que tiene camiones registrados.'];
            }

            $this->modelo->eliminar($id);
            return ['tipo' => 'success', 'mensaje' => 'Línea eliminada correctamente.'];
        }

        if ($nombre === '') {
            return ['tipo' => 'danger', 'mensaje' => 'Ingresa el nombre de la línea.'];
        }

        if ($accion === 'agregar') {
            if ($this->modelo->buscarPorNombre($nombre)) {
                return ['tipo' => 'warning', 'mensaje' => 'Esa línea ya está registrada.'];
            }

            $this->modelo->crear($nombre);
            return ['tipo' => 'success', 'mensaje' => 'Línea agregada correctamente.'];
        }

        if ($accion === 'modificar' && $id > 0) {
            if ($this->modelo->buscarPorNombre($nombre, $id)) {
                return ['tipo' => 'warning', 'mensaje' => 'Ya existe otra línea con ese nombre.'];
            }

            $this->modelo->actualizar($id, $nombre);
            return ['tipo' => 'success', 'mensaje' => 'Línea modificada correctamente.'];
        }

        return ['tipo' => 'danger', 'mensaje' => 'Selecciona una línea válida para modificar.'];
    }
}