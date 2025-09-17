<?php
/**
 * Configuración de la conexión a la base de datos
 */

// 1. LA INSTANCIA ÚNICA (el "control remoto")
// 'private static' significa que esta variable pertenece a la CLASE, no a un objeto individual.
// Es el espacio en memoria donde guardaremos nuestro único objeto de conexión. Inicia como 'null'.
class Database {
    private static $instance = null;
    private $pdo;
    
    // Configuración de la base de datos
    // 1. PROPIEDADES DE CONFIGURACIÓN
    // 'private' significa que estas variables solo pueden ser usadas dentro de esta clase.
    // Esto protege la información y la mantiene organizada en un solo lugar.
    private $host = '127.0.0.1';
    private $port = '3306';
    private $dbname = 'webservicesbd';
    private $username = 'root';
    private $password = '';
    
    /**
     * Constructor privado para implementar Singleton
     */

    // 2. EL CONSTRUCTOR PRIVADO (la "puerta con candado")
    // Al ser 'private', nadie desde fuera de la clase puede hacer "new Database()".
    private function __construct() {
        try {
            $dsn = "mysql:host={$this->host};port={$this->port};dbname={$this->dbname};charset=utf8mb4";
            $this->pdo = new PDO($dsn, $this->username, $this->password);
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            die('Error de conexión: ' . $e->getMessage());
        }
    }
    
    /**
     * Obtener instancia única de la conexión
     * @return Database
     */

    // 3. EL PUNTO DE ACCESO GLOBAL (la "puerta principal")
    // 'public static' significa que podemos llamar a este método directamente desde la clase
    // sin necesidad de crear un objeto: Database::getInstance(). Es nuestra única forma de entrar.
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Obtener conexión PDO
     * @return PDO
     */

    // 4. EL MÉTODO PARA OBTENER LA CONEXIÓN
    // Una vez que tenemos la instancia única con getInstance(), usamos este método
    // para obtener el objeto PDO y poder hacer consultas.
    public function getConnection() {
        return $this->pdo;
    }
}
?>
