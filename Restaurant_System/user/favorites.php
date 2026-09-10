<?php
include 'header.php';

if (!isset($_SESSION['user_id'])) {
    // Set alert message in session
    $_SESSION['alert_message'] = "Please log in first to view your favorites.";
    $_SESSION['alert_type'] = "warning";
    
    // Redirect to login page
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get favorite foods
$query = "SELECT f.* FROM favorites fav
          JOIN menu f ON fav.menu_id = f.id
          WHERE fav.user_id = '$user_id'
          ORDER BY fav.created_at DESC";
$res = mysqli_query($link, $query);
$count = mysqli_num_rows($res);
?>

<!-- Page Title -->
<section class="page-title" style="background-image: url(assets/images/background/11.jpg)">
    <div class="auto-container">
        <h1>My Favorites</h1>
        <ul class="bread-crumb clearfix">
            <li><a href="index.php">Home</a></li>
            <li>Favorites</li>
        </ul>
    </div>
</section>
<!-- End Page Title -->
<style>
    /* Animations */
    @keyframes popup {
        0% {
            opacity: 0;
            transform: scale(0.9);
        }
        100% {
            opacity: 1;
            transform: scale(1);
        }
    }

    @keyframes fadeInUp {
        0% {
            opacity: 0;
            transform: translateY(15px);
        }
        100% {
            opacity: 1;
            transform: translateY(0);
        }
    }

    body {
        background-color: rgba(241, 241, 241, 0.8);
    }

    .theme-btn.btn-style-one1.btn-sm,
    button[name="addToCartBtn"].theme-btn {
        background-color: #e91e63 !important;
        color: #fff !important;
        border: 2px solid #e91e63;
        padding: 10px 25px;
        border-radius: 5px;
        font-weight: 600;
        transition: all 0.4s ease, transform 0.3s ease;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        max-width: 150px;
        box-shadow: 0 6px 15px rgba(233, 30, 99, 0.4), 0 0 10px rgba(233, 30, 99, 0.2);
    }

    .theme-btn.btn-style-one1.btn-sm:hover,
    button[name="addToCartBtn"].theme-btn:hover {
        background-color: #fff !important;
        color: #e91e63 !important;
        border-color: #e91e63;
        box-shadow: 0 14px 35px rgba(233, 30, 99, 0.5), 0 0 20px rgba(233, 30, 99, 0.3);
        transform: scale(1.06) translateY(-3px);
    }

    .favorites-section .shop-item .inner-box {
        background: white;
        overflow: hidden;
        height: 450px;
        display: flex;
        flex-direction: column;
        box-shadow:
            0 10px 20px rgba(0, 0, 0, 0.15),
            0 6px 10px rgba(0, 0, 0, 0.1),
            0 0 15px rgba(0, 0, 0, 0.05);
        border-radius: 12px;
        transition: all 0.4s ease, transform 0.3s ease;
        margin-bottom: 30px;
        animation: popup 0.5s ease-out;
    }

    .favorites-section .shop-item .inner-box:hover {
        transform: scale(1.05) translateY(-6px);
        box-shadow:
            0 20px 40px rgba(0, 0, 0, 0.25),
            0 10px 15px rgba(0, 0, 0, 0.15),
            0 0 20px rgba(0, 0, 0, 0.1);
    }

    .favorites-section .shop-item .image {
        position: relative;
        height: 250px;
        overflow: hidden;
        border-top-left-radius: 12px;
        border-top-right-radius: 12px;
    }

    .favorites-section .shop-item .image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.5s ease;
    }

    .favorites-section .shop-item .inner-box:hover .image img {
        transform: scale(1.08);
    }

    .favorites-section .shop-item .lower-content {
        flex: 1;
        display: flex;
        flex-direction: column;
        padding: 15px;
        animation: fadeInUp 0.6s ease forwards;
    }

    .favorites-section .shop-item .lower-content h3 {
        margin-bottom: 5px;
        font-size: 1.2em;
        max-height: 2.6em;
        line-height: 1.3em;
        overflow: hidden;
        text-overflow: ellipsis;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        color: #333;
    }

    .favorites-section .shop-item .lower-content .category {
        font-size: 0.8em;
        color: #666;
        margin-bottom: 5px;
        height: 1.3em;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .favorites-section .shop-item .lower-content .text {
        font-size: 0.9em;
        color: #555;
        margin-bottom: 10px;
        height: 2.7em;
        line-height: 1.35em;
        overflow: hidden;
        text-overflow: ellipsis;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
    }

    .favorites-section .shop-item .lower-content .price {
        margin-bottom: 10px;
        font-size: 1.0em;
        font-weight: bold;
        color: #000;
    }

    .favorites-section .price del {
        margin-right: 5px;
        color: #999;
        font-weight: normal;
    }

    .favorites-section .stock-info {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-top: auto;
        margin-bottom: 10px;
        font-size: 0.9em;
        color: #888;
    }

    .favorites-section .stock-info .favorite-icon i {
        color: #e91e63;
        font-size: 1.4em;
        transition: transform 0.3s ease;
    }

    .favorites-section .stock-info .favorite-icon i:hover {
        transform: scale(1.3) rotate(-10deg);
    }


    .stock-badge { right: 10px; }
    .stock-badge.unavailable { background: #c30010; }
    .stock-badge.low-stock { background: #ff9800; }
    .stock-badge.in-stock { background: #28a745; }

    .favorites-section .shop-item .lower-content .theme-btn.btn-style-one1.btn-sm {
        width: 100%;
        margin-top: auto;
    }
</style>


<section class="favorites-section">
    <div class="auto-container">
        <div class="sec-title centered">
            <h2>Your Favorite Foods</h2>
            <div class="text">Quickly access your favorite dishes</div>
        </div>
        <div class="row clearfix">
            <?php if ($count == 0): ?>
                <div class="col-12 text-center">
                    <h3>You have no favorites yet.</h3>
                    <a href="menu.php" class="theme-btn btn-style-one mt-3">Browse Menu</a>
                </div>
            <?php else: ?>
                <?php while ($row = mysqli_fetch_array($res)): ?>
                <div class="shop-item col-lg-4 col-md-6 col-sm-12">
                    <div class="inner-box">
                        <div class="image">
                            <a href="coffee.php?id=<?php echo $row['id']; ?>">
                                <img src="<?php echo "../admin/" . $row['menu_image']; ?>" alt="<?php echo htmlspecialchars($row['menu_name']); ?>"/>
                            </a>

                        </div>
                        <div class="lower-content">
                            <h3><a href="coffee.php?id=<?php echo $row['id']; ?>"><?php echo htmlspecialchars($row['menu_name']); ?></a></h3>
                            <div class="category"><?php echo htmlspecialchars($row['menu_category']); ?></div>
                            <div class="text">
                                <?php
                                    $description = htmlspecialchars($row['menu_description']);
                                    if (strlen($description) > 40) {
                                        echo substr($description, 0, 40) . "...";
                                    } else {
                                        echo $description;
                                    }
                                ?>
                            </div>
                            <div class="price">
                                <?php if ($row['menu_discount_price'] > 0 && $row['menu_discount_price'] < $row['menu_original_price']): ?>
                                    <del>₱<?php echo number_format($row['menu_original_price'], 2); ?></del> ₱<?php echo number_format($row['menu_discount_price'], 2); ?>
                                <?php else: ?>
                                    ₱<?php echo number_format($row['menu_original_price'], 2); ?>
                                <?php endif; ?>
                            </div>
                            <div class="stock-info">
                                <div> <!-- Stock text -->
                                    <?php if ($row['menu_stock'] <= 0): ?>
                                        <span style="color:#c30010;font-weight:bold;">Out of Stock</span>
                                    <?php elseif ($row['menu_stock'] <= 5): ?>
                                        <span style="color:#ff9800;font-weight:bold;">Low Stock: <?php echo $row['menu_stock']; ?></span>
                                    <?php else: ?>
                                        <span style="color:#28a745;font-weight:bold;">Available</span>
                                    <?php endif; ?>
                                </div>
                                <div class="favorite-icon"> <!-- Favorite Icon -->
                                    <a href="toggle_favorite.php?menu_id=<?php echo $row['id']; ?>&redirect_url=favorites.php" title="Remove from Favorites">
                                        <i class="fas fa-heart"></i> <!-- Solid heart for favorited items -->  
                                    </a>
                                </div>
                            </div>
                            <div class="mt-2 text-center">
                                <a href="coffee.php?id=<?php echo $row['id']; ?>" class="theme-btn btn-style-one1 btn-sm">Order Now</a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php include 'footer.php'; ?> 