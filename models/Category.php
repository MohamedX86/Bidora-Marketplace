<?php

require_once __DIR__ . '/../config/Database.php';

class Category
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    public function getAll()
    {
        $sql = "SELECT * FROM categories ORDER BY id ASC";

        $result = $this->db->query($sql);

        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function getById($id)
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM categories WHERE id = ?"
        );

        $stmt->bind_param("i", $id);
        $stmt->execute();

        return $stmt->get_result()->fetch_assoc();
    }

    public function getWithProductCount()
    {
        $sql = "SELECT categories.id, categories.name,
                       COUNT(products.id) AS product_count,
                       (
                           SELECT pi.image_path
                           FROM product_images pi
                           JOIN products p2 ON p2.id = pi.product_id
                           JOIN catalog c2 ON c2.id = p2.catalog_id
                           WHERE c2.category_id = categories.id
                           AND p2.status = 'active'
                           ORDER BY p2.id ASC, pi.id ASC
                           LIMIT 1
                       ) AS cover_image
                FROM categories
                LEFT JOIN catalog
                    ON catalog.category_id = categories.id
                LEFT JOIN products
                    ON products.catalog_id = catalog.id
                    AND products.status = 'active'
                GROUP BY categories.id, categories.name
                ORDER BY categories.id ASC";

        $result = $this->db->query($sql);

        return $result->fetch_all(MYSQLI_ASSOC);
    }
}
