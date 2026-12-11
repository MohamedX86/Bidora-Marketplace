<?php

require_once __DIR__ . '/../config/Database.php';

class BarcodeController
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    public function index()
    {
        $barcode = $_GET['barcode'] ?? '';

        $barcode = is_string($barcode)
            ? trim($barcode)
            : '';

        $product = null;
        $offers = [];
        $error = '';
        $searched = isset($_GET['barcode']);

        if ($searched) {

            if ($barcode === '' || mb_strlen($barcode) > 64) {

                $error = "Please enter a valid barcode.";

            } else {

                $stmt = $this->db->prepare(
                    "SELECT c.*, cat.name AS category_name
                     FROM catalog c
                     JOIN categories cat
                        ON c.category_id = cat.id
                     WHERE c.barcode = ?
                     LIMIT 1"
                );

                $stmt->bind_param("s", $barcode);
                $stmt->execute();

                $product = $stmt->get_result()->fetch_assoc();

                if ($product) {

                    $catalogId = (int)$product['id'];

                    $sql = "SELECT
                                p.*,
                                s.name AS store_name,
                                (p.price + p.shipping_fee) AS total_price,

                                (SELECT pi.image_path
                                 FROM product_images pi
                                 WHERE pi.product_id = p.id
                                 ORDER BY pi.id ASC
                                 LIMIT 1) AS image_path

                            FROM products p

                            JOIN stores s
                                ON p.store_id = s.id

                            WHERE p.catalog_id = ?
                            AND p.status = 'active'
                            AND p.sale_type = 'fixed'
                            AND p.stock > 0

                            ORDER BY total_price ASC, p.id ASC";

                    $stmt = $this->db->prepare($sql);

                    $stmt->bind_param("i", $catalogId);
                    $stmt->execute();

                    $offers = $stmt->get_result()
                                   ->fetch_all(MYSQLI_ASSOC);

                } else {

                    $error = "Barcode not found in our catalog.";
                }
            }
        }

        $pageTitle = "Scan & Compare - Bidora";

        require __DIR__ . '/../views/barcode/index.php';
    }
}
