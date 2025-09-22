<?php
/**
 * Book Store API - Complete Backend
 * This file handles all CRUD operations for the book store
 */

// Database configuration
class Database {
    private $host = 'localhost';
    private $db_name = 'bookstore';
    private $username = 'root'; // Change as needed
    private $password = '';     // Change as needed
    private $conn;

    public function getConnection() {
        $this->conn = null;
        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name,
                $this->username,
                $this->password
            );
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        } catch(PDOException $exception) {
            echo json_encode([
                'error' => true,
                'message' => 'Connection failed: ' . $exception->getMessage()
            ]);
            exit();
        }
        return $this->conn;
    }
}

// Book class for handling book operations
class Book {
    private $conn;
    private $table_name = "books";

    public $id;
    public $title;
    public $author;
    public $book_type;
    public $price;
    public $created_at;
    public $updated_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Create book
    public function create() {
        $query = "INSERT INTO " . $this->table_name . "
                SET title=:title, author=:author, book_type=:book_type, 
                    price=:price, created_at=NOW(), updated_at=NOW()";

        $stmt = $this->conn->prepare($query);

        // Sanitize inputs
        $this->title = htmlspecialchars(strip_tags($this->title));
        $this->author = htmlspecialchars(strip_tags($this->author));
        $this->book_type = htmlspecialchars(strip_tags($this->book_type));
        $this->price = htmlspecialchars(strip_tags($this->price));

        // Bind values
        $stmt->bindParam(":title", $this->title);
        $stmt->bindParam(":author", $this->author);
        $stmt->bindParam(":book_type", $this->book_type);
        $stmt->bindParam(":price", $this->price);

        if($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }
        return false;
    }

    // Read all books
    public function read() {
        $query = "SELECT id, title, author, book_type, price, 
                         created_at, updated_at
                  FROM " . $this->table_name . "
                  ORDER BY created_at DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt;
    }

    // Read single book
    public function readOne() {
        $query = "SELECT id, title, author, book_type, price, 
                         created_at, updated_at
                  FROM " . $this->table_name . "
                  WHERE id = ?
                  LIMIT 0,1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);
        $stmt->execute();

        $row = $stmt->fetch();

        if($row) {
            $this->title = $row['title'];
            $this->author = $row['author'];
            $this->book_type = $row['book_type'];
            $this->price = $row['price'];
            $this->created_at = $row['created_at'];
            $this->updated_at = $row['updated_at'];
            return true;
        }
        return false;
    }

    // Update book
    public function update() {
        $query = "UPDATE " . $this->table_name . "
                SET title = :title,
                    author = :author,
                    book_type = :book_type,
                    price = :price,
                    updated_at = NOW()
                WHERE id = :id";

        $stmt = $this->conn->prepare($query);

        // Sanitize
        $this->title = htmlspecialchars(strip_tags($this->title));
        $this->author = htmlspecialchars(strip_tags($this->author));
        $this->book_type = htmlspecialchars(strip_tags($this->book_type));
        $this->price = htmlspecialchars(strip_tags($this->price));
        $this->id = htmlspecialchars(strip_tags($this->id));

        // Bind values
        $stmt->bindParam(':title', $this->title);
        $stmt->bindParam(':author', $this->author);
        $stmt->bindParam(':book_type', $this->book_type);
        $stmt->bindParam(':price', $this->price);
        $stmt->bindParam(':id', $this->id);

        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Delete book
    public function delete() {
        $query = "DELETE FROM " . $this->table_name . " WHERE id = ?";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);

        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Search books
    public function search($keywords) {
        $query = "SELECT id, title, author, book_type, price, 
                         created_at, updated_at
                  FROM " . $this->table_name . "
                  WHERE title LIKE ? OR author LIKE ? OR book_type LIKE ?
                  ORDER BY created_at DESC";

        $stmt = $this->conn->prepare($query);
        
        $keywords = htmlspecialchars(strip_tags($keywords));
        $keywords = "%{$keywords}%";
        
        $stmt->bindParam(1, $keywords);
        $stmt->bindParam(2, $keywords);
        $stmt->bindParam(3, $keywords);
        
        $stmt->execute();
        return $stmt;
    }

    // Filter by book type
    public function filterByType($book_type) {
        $query = "SELECT id, title, author, book_type, price, 
                         created_at, updated_at
                  FROM " . $this->table_name . "
                  WHERE book_type = ?
                  ORDER BY created_at DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $book_type);
        $stmt->execute();
        return $stmt;
    }

    // Get statistics
    public function getStats() {
        $query = "SELECT 
                    COUNT(*) as total_books,
                    SUM(price) as total_value,
                    AVG(price) as avg_price,
                    COUNT(DISTINCT book_type) as unique_types
                  FROM " . $this->table_name;

        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetch();
    }

    // Get book types with counts
    public function getBookTypeStats() {
        $query = "SELECT book_type, COUNT(*) as count 
                  FROM " . $this->table_name . " 
                  GROUP BY book_type 
                  ORDER BY count DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }
}

// Handle CORS
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Initialize database and book object
$database = new Database();
$db = $database->getConnection();
$book = new Book($db);

// Get request method
$request_method = $_SERVER["REQUEST_METHOD"];

// Handle different HTTP methods
switch($request_method) {
    case 'GET':
        handleGetRequest($book);
        break;
    case 'POST':
        handlePostRequest($book);
        break;
    case 'PUT':
        handlePutRequest($book);
        break;
    case 'DELETE':
        handleDeleteRequest($book);
        break;
    default:
        http_response_code(405);
        echo json_encode(['error' => true, 'message' => 'Method not allowed']);
        break;
}

function handleGetRequest($book) {
    // Check for specific routes
    if (isset($_GET['id'])) {
        // Get single book
        $book->id = $_GET['id'];
        if ($book->readOne()) {
            echo json_encode([
                'id' => $book->id,
                'title' => $book->title,
                'author' => $book->author,
                'bookType' => $book->book_type,
                'price' => floatval($book->price),
                'created_at' => $book->created_at,
                'updated_at' => $book->updated_at
            ]);
        } else {
            http_response_code(404);
            echo json_encode(['error' => true, 'message' => 'Book not found']);
        }
    } elseif (isset($_GET['search'])) {
        // Search books
        $stmt = $book->search($_GET['search']);
        $books = [];
        while ($row = $stmt->fetch()) {
            $books[] = [
                'id' => intval($row['id']),
                'title' => $row['title'],
                'author' => $row['author'],
                'bookType' => $row['book_type'],
                'price' => floatval($row['price']),
                'created_at' => $row['created_at'],
                'updated_at' => $row['updated_at']
            ];
        }
        echo json_encode($books);
    } elseif (isset($_GET['type'])) {
        // Filter by book type
        $stmt = $book->filterByType($_GET['type']);
        $books = [];
        while ($row = $stmt->fetch()) {
            $books[] = [
                'id' => intval($row['id']),
                'title' => $row['title'],
                'author' => $row['author'],
                'bookType' => $row['book_type'],
                'price' => floatval($row['price']),
                'created_at' => $row['created_at'],
                'updated_at' => $row['updated_at']
            ];
        }
        echo json_encode($books);
    } elseif (isset($_GET['stats'])) {
        // Get statistics
        $stats = $book->getStats();
        $typeStats = $book->getBookTypeStats();
        
        $typeStatsArray = [];
        while ($row = $typeStats->fetch()) {
            $typeStatsArray[] = [
                'type' => $row['book_type'],
                'count' => intval($row['count'])
            ];
        }
        
        echo json_encode([
            'total_books' => intval($stats['total_books']),
            'total_value' => floatval($stats['total_value']),
            'avg_price' => floatval($stats['avg_price']),
            'unique_types' => intval($stats['unique_types']),
            'type_breakdown' => $typeStatsArray
        ]);
    } else {
        // Get all books
        $stmt = $book->read();
        $books = [];
        while ($row = $stmt->fetch()) {
            $books[] = [
                'id' => intval($row['id']),
                'title' => $row['title'],
                'author' => $row['author'],
                'bookType' => $row['book_type'],
                'price' => floatval($row['price']),
                'created_at' => $row['created_at'],
                'updated_at' => $row['updated_at']
            ];
        }
        echo json_encode($books);
    }
}

function handlePostRequest($book) {
    // Get posted data
    $data = json_decode(file_get_contents("php://input"));
    
    if (!empty($data->title) && !empty($data->author) && 
        !empty($data->bookType) && !empty($data->price)) {
        
        $book->title = $data->title;
        $book->author = $data->author;
        $book->book_type = $data->bookType;
        $book->price = $data->price;
        
        if ($book->create()) {
            http_response_code(201);
            echo json_encode([
                'success' => true,
                'message' => 'Book created successfully',
                'id' => $book->id
            ]);
        } else {
            http_response_code(503);
            echo json_encode([
                'error' => true,
                'message' => 'Unable to create book'
            ]);
        }
    } else {
        http_response_code(400);
        echo json_encode([
            'error' => true,
            'message' => 'Unable to create book. Data is incomplete.'
        ]);
    }
}

function handlePutRequest($book) {
    // Get posted data
    $data = json_decode(file_get_contents("php://input"));
    
    if (isset($_GET['id'])) {
        $book->id = $_GET['id'];
        
        if (!empty($data->title) && !empty($data->author) && 
            !empty($data->bookType) && !empty($data->price)) {
            
            $book->title = $data->title;
            $book->author = $data->author;
            $book->book_type = $data->bookType;
            $book->price = $data->price;
            
            if ($book->update()) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Book updated successfully'
                ]);
            } else {
                http_response_code(503);
                echo json_encode([
                    'error' => true,
                    'message' => 'Unable to update book'
                ]);
            }
        } else {
            http_response_code(400);
            echo json_encode([
                'error' => true,
                'message' => 'Unable to update book. Data is incomplete.'
            ]);
        }
    } else {
        http_response_code(400);
        echo json_encode([
            'error' => true,
            'message' => 'Book ID is required for update'
        ]);
    }
}

function handleDeleteRequest($book) {
    if (isset($_GET['id'])) {
        $book->id = $_GET['id'];
        
        if ($book->delete()) {
            echo json_encode([
                'success' => true,
                'message' => 'Book deleted successfully'
            ]);
        } else {
            http_response_code(503);
            echo json_encode([
                'error' => true,
                'message' => 'Unable to delete book'
            ]);
        }
    } else {
        http_response_code(400);
        echo json_encode([
            'error' => true,
            'message' => 'Book ID is required for deletion'
        ]);
    }
}
?>
