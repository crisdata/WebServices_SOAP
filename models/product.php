<?php
/**
 * Modelo de Producto
 * Maneja todas las operaciones de base de datos para productos
 */

require_once __DIR__ . '/../config/database.php';

class Product {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    /**
     * Validar datos del producto
     * @param array $data Datos del producto
     * @return array Array con estado y mensaje
     */
    private function validateProduct($data) {
        $errors = [];
        
        // Validación del nombre (Historia 1 - Criterio: mayor a 2 caracteres)
        if (!isset($data['nombre']) || strlen(trim($data['nombre'])) <= 2) {
            $errors[] = "El nombre del producto debe tener mas de 2 caracteres";
        }
        
        // Validación de marca
        if (!isset($data['marca']) || empty(trim($data['marca']))) {
            $errors[] = "La marca es requerida";
        }
        
        // Validación de categoría
        if (!isset($data['categoria_id']) || !is_numeric($data['categoria_id'])) {
            $errors[] = "La categoría es requerida y debe ser numerica";
        }
        
        // Validación de precio
        if (!isset($data['precio']) || !is_numeric($data['precio']) || $data['precio'] < 0) {
            $errors[] = "El precio debe ser un numero positivo";
        }
        
        // Validación de cantidad
        if (!isset($data['cantidad']) || !is_numeric($data['cantidad']) || $data['cantidad'] < 0) {
            $errors[] = "La cantidad debe ser un numero entero positivo";
        }
        
        if (count($errors) > 0) {
            return ['valid' => false, 'errors' => implode(', ', $errors)];
        }
        
        return ['valid' => true];
    }
    
    /**
     * Insertar nuevo producto (Historia 1)
     * @param array $data Datos del producto
     * @return array Resultado de la operación
     */
    public function insert($data) {
        // Validar datos
        $validation = $this->validateProduct($data);
        if (!$validation['valid']) {
            return ['success' => false, 'message' => $validation['errors']];
        }
        
        try {
            $sql = "INSERT INTO tb_producto (nombre, marca, categoria_id, precio, cantidad, descripcion) 
                    VALUES (:nombre, :marca, :categoria_id, :precio, :cantidad, :descripcion)";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':nombre', $data['nombre']);
            $stmt->bindParam(':marca', $data['marca']);
            $stmt->bindParam(':categoria_id', $data['categoria_id']);
            $stmt->bindParam(':precio', $data['precio']);
            $stmt->bindParam(':cantidad', $data['cantidad']);
            $stmt->bindParam(':descripcion', $data['descripcion']);
            
            $stmt->execute();
            
            return [
                'success' => true, 
                'message' => 'Producto insertado correctamente',
                'id' => $this->db->lastInsertId()
            ];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Error al insertar: ' . $e->getMessage()];
        }
    }
    
    /**
     * Listar todos los productos no eliminados (Historia 1)
     * @return array Lista de productos
     */
    public function listAll() {
        try {
            $sql = "SELECT p.*, c.nombre as categoria_nombre 
                    FROM tb_producto p 
                    INNER JOIN tb_categoria c ON p.categoria_id = c.id 
                    WHERE p.deleted = FALSE 
                    ORDER BY p.nombre";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            
            return [
                'success' => true,
                'data' => $stmt->fetchAll()
            ];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Error al listar: ' . $e->getMessage()];
        }
    }
    
    /**
     * Actualizar producto (Historia 1)
     * @param int $id ID del producto
     * @param array $data Nuevos datos
     * @return array Resultado de la operación
     */
    public function update($id, $data) {
        // Validar datos
        $validation = $this->validateProduct($data);
        if (!$validation['valid']) {
            return ['success' => false, 'message' => $validation['errors']];
        }
        
        try {
            $sql = "UPDATE tb_producto 
                    SET nombre = :nombre, marca = :marca, categoria_id = :categoria_id, 
                        precio = :precio, cantidad = :cantidad, descripcion = :descripcion 
                    WHERE id = :id AND deleted = FALSE";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':id', $id);
            $stmt->bindParam(':nombre', $data['nombre']);
            $stmt->bindParam(':marca', $data['marca']);
            $stmt->bindParam(':categoria_id', $data['categoria_id']);
            $stmt->bindParam(':precio', $data['precio']);
            $stmt->bindParam(':cantidad', $data['cantidad']);
            $stmt->bindParam(':descripcion', $data['descripcion']);
            
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                return ['success' => true, 'message' => 'Producto actualizado correctamente'];
            } else {
                return ['success' => false, 'message' => 'Producto no encontrado o ya eliminado'];
            }
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Error al actualizar: ' . $e->getMessage()];
        }
    }
    
    /**
     * Eliminar producto (borrado lógico) (Historia 1)
     * @param int $id ID del producto
     * @return array Resultado de la operación
     */
    public function delete($id) {
        try {
            $sql = "UPDATE tb_producto SET deleted = TRUE WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                return ['success' => true, 'message' => 'Producto eliminado correctamente'];
            } else {
                return ['success' => false, 'message' => 'Producto no encontrado'];
            }
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Error al eliminar: ' . $e->getMessage()];
        }
    }
    
    /**
     * Buscar productos por categoría (Historia 3)
     * @param int $categoria_id ID de la categoría
     * @return array Lista de productos
     */
    public function findByCategory($categoria_id) {
        try {
            // Primero verificar si la categoría está activa
            $sqlCategory = "SELECT estado FROM tb_categoria WHERE id = :categoria_id";
            $stmtCategory = $this->db->prepare($sqlCategory);
            $stmtCategory->bindParam(':categoria_id', $categoria_id);
            $stmtCategory->execute();
            
            $categoria = $stmtCategory->fetch();
            
            if (!$categoria) {
                return ['success' => false, 'message' => 'Categoria no encontrada'];
            }
            
            if ($categoria['estado'] !== 'Activo') {
                return ['success' => false, 'message' => 'No hay productos asociados a la categoria (categoria inactiva)'];
            }
            
            // Buscar productos de la categoría activa
            $sql = "SELECT p.*, c.nombre as categoria_nombre 
                    FROM tb_producto p 
                    INNER JOIN tb_categoria c ON p.categoria_id = c.id 
                    WHERE p.categoria_id = :categoria_id 
                    AND p.deleted = FALSE 
                    ORDER BY p.nombre";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':categoria_id', $categoria_id);
            $stmt->execute();
            
            $products = $stmt->fetchAll();
            
            if (count($products) === 0) {
                return ['success' => false, 'message' => 'No hay productos en esta categoria'];
            }
            
            return ['success' => true, 'data' => $products];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Error al buscar: ' . $e->getMessage()];
        }
    }
    
    /**
     * Buscar producto por nombre (Historia 4)
     * @param string $nombre Nombre a buscar
     * @return array Productos encontrados
     */
    public function findByName($nombre) {
        // Validación: parámetro mayor a 2 caracteres
        if (strlen(trim($nombre)) <= 2) {
            return ['success' => false, 'message' => 'El parametro de busqueda debe tener mas de 2 caracteres'];
        }
        
        try {
            $sql = "SELECT p.*, c.nombre as categoria_nombre 
                    FROM tb_producto p 
                    INNER JOIN tb_categoria c ON p.categoria_id = c.id 
                    WHERE p.nombre LIKE :nombre 
                    AND p.deleted = FALSE 
                    AND p.cantidad > 0 
                    ORDER BY p.nombre";
            
            $searchTerm = '%' . $nombre . '%';
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':nombre', $searchTerm);
            $stmt->execute();
            
            $products = $stmt->fetchAll();
            
            if (count($products) === 0) {
                return ['success' => false, 'message' => 'No se encontraron productos con ese nombre'];
            }
            
            return ['success' => true, 'data' => $products];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Error al buscar: ' . $e->getMessage()];
        }
    }
    
    /**
     * Listar productos por rango de precio (Historia 5)
     * @param float $precio_min Precio mínimo
     * @param float $precio_max Precio máximo
     * @return array Lista de productos
     */
    public function findByPriceRange($precio_min, $precio_max) {
        // Validación de parámetros
        if (!is_numeric($precio_min) || !is_numeric($precio_max)) {
            return ['success' => false, 'message' => 'Los precios deben ser valores numericos'];
        }
        
        if ($precio_min < 0 || $precio_max < 0) {
            return ['success' => false, 'message' => 'Los precios no pueden ser negativos'];
        }
        
        if ($precio_min > $precio_max) {
            return ['success' => false, 'message' => 'El precio minimo no puede ser mayor al precio maximo'];
        }
        
        try {
            $sql = "SELECT p.*, c.nombre as categoria_nombre 
                    FROM tb_producto p 
                    INNER JOIN tb_categoria c ON p.categoria_id = c.id 
                    WHERE p.precio BETWEEN :precio_min AND :precio_max 
                    AND p.deleted = FALSE 
                    ORDER BY p.precio";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':precio_min', $precio_min);
            $stmt->bindParam(':precio_max', $precio_max);
            $stmt->execute();
            
            $products = $stmt->fetchAll();
            
            if (count($products) === 0) {
                return ['success' => false, 'message' => 'No se encontraron productos en ese rango de precio'];
            }
            
            return ['success' => true, 'data' => $products];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Error al buscar: ' . $e->getMessage()];
        }
    }
}
?>