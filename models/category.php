<?php
/**
 * Modelo de Categoría
 * Maneja todas las operaciones de base de datos para categorías
 */

require_once __DIR__ . '/../config/database.php';

class Category {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    /**
     * Listar todas las categorías (Historia 2)
     * @return array Lista de categorías
     */
    public function listAll() {
        try {
            $sql = "SELECT * FROM tb_categoria ORDER BY nombre";
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            
            return [
                'success' => true,
                'data' => $stmt->fetchAll()
            ];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Error al listar categorias: ' . $e->getMessage()];
        }
    }
    
    /**
     * Actualizar estado de categoría (Historia 2)
     * @param int $id ID de la categoría
     * @param string $estado Nuevo estado (Activo/Inactivo)
     * @return array Resultado de la operación
     */
    public function updateStatus($id, $estado) {
        // Validar estado
        if (!in_array($estado, ['Activo', 'Inactivo'])) {
            return ['success' => false, 'message' => 'Estado invalido. Debe ser Activo o Inactivo'];
        }
        
        try {
            $sql = "UPDATE tb_categoria SET estado = :estado WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':id', $id);
            $stmt->bindParam(':estado', $estado);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                return ['success' => true, 'message' => 'Estado de categoria actualizado correctamente'];
            } else {
                return ['success' => false, 'message' => 'Categoria no encontrada'];
            }
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Error al actualizar: ' . $e->getMessage()];
        }
    }
}
?>