<?php
include 'header.php';
require_once __DIR__ . '/../includes/menu_inventory.php';
menu_inventory_ensure_schema($link);

if (!isset($_SESSION['user_id'])) {

    $_SESSION['alert_message'] = "Please log in first to view your favorites.";
    $_SESSION['alert_type'] = "warning";

    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

/* GET FAVORITES */
$query = "SELECT f.* FROM favorites fav
          JOIN menu f ON fav.menu_id = f.id
          WHERE fav.user_id = '$user_id'
          ORDER BY fav.created_at DESC";

$res = mysqli_query($link, $query);
$count = mysqli_num_rows($res);
?>

<!--================ PAGE TITLE =================-->
<section class="page-title" style="background-image: url(assets/images/background/11.jpg)">
    <div class="auto-container">
        <h1>My Favorites</h1>

        <ul class="bread-crumb clearfix">
            <li><a href="index.php">Home</a></li>
            <li>Favorites</li>
        </ul>
    </div>
</section>
<!--================ END PAGE TITLE =================-->

<!-- Favorite Toast Notification -->
<?php if(isset($_GET['favorite_action'])): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    if (typeof AppDialog !== 'undefined') {
        var itemName = '<?php echo isset($_GET['item']) ? addslashes(htmlspecialchars($_GET['item'])) : 'Item'; ?>';
        var action = '<?php echo $_GET['favorite_action']; ?>';
        
        if (action === 'added') {
            AppDialog.toast('Item added to favorites: ' + itemName, 'success', 4000);
        } else if (action === 'removed') {
            AppDialog.toast('Item removed from favorites: ' + itemName, 'info', 4000);
        }
        
        // Remove the query parameters from URL without reloading
        if (window.history && window.history.replaceState) {
            var url = new URL(window.location);
            url.searchParams.delete('favorite_action');
            url.searchParams.delete('item');
            window.history.replaceState({}, document.title, url.toString());
        }
    }
});
</script>
<?php endif; ?>

<style>
    :root {
        --coffee-brown: #C68642;
        --coffee-brown-dark: #a86f35;
        --coffee-brown-title: #5c4033;
        --coffee-shadow: rgba(198, 134, 66, 0.35);
        --coffee-shadow-hover: rgba(168, 111, 53, 0.45);
    }

    body {
        background-color: rgba(241, 241, 241, 0.8);
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    /*================ ANIMATIONS ================*/

    @keyframes popup {
        0% {
            opacity: 0;
            transform: scale(0.85);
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

    /*================ BUTTON STYLE ================*/

    .theme-btn.btn-style-one1.btn-sm {
        background-color: var(--coffee-brown) !important;
        color: #fff !important;
        border: 2px solid var(--coffee-brown);
        padding: 5px 15px;
        border-radius: 5px;
        font-weight: 600;
        font-size: 12px;
        transition: all 0.4s ease, transform 0.3s ease;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        box-shadow: 0 6px 14px var(--coffee-shadow);
        width: auto;
    }

    .theme-btn.btn-style-one1.btn-sm:hover {
        background-color: #fff !important;
        color: var(--coffee-brown) !important;
        border-color: var(--coffee-brown);
        box-shadow: 0 10px 22px var(--coffee-shadow-hover);
        transform: scale(1.05) translateY(-3px);
    }

    /*================ CARD STYLE ================*/

    .favorites-section .shop-item .inner-box {
        background: #fff;
        overflow: hidden;
        height: 450px;
        display: flex;
        flex-direction: column;
        border-radius: 12px;
        transition: all 0.4s ease;
        margin-bottom: 25px;
        animation: popup 0.5s ease-out;

        box-shadow:
            0 10px 20px rgba(0, 0, 0, 0.12),
            0 6px 6px rgba(0, 0, 0, 0.10),
            0 0 10px rgba(0, 0, 0, 0.08);
    }

    .favorites-section .shop-item .inner-box:hover {
        transform: scale(1.05) translateY(-6px);

        box-shadow:
            0 20px 40px rgba(0, 0, 0, 0.25),
            0 10px 15px rgba(0, 0, 0, 0.15),
            0 0 20px rgba(0, 0, 0, 0.1);
    }

    /*================ IMAGE ================*/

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
        transform: scale(1.1);
    }

    /*================ CONTENT ================*/

    .favorites-section .shop-item .lower-content {
        flex: 1;
        display: flex;
        flex-direction: column;
        padding: 12px;
        animation: fadeInUp 0.6s ease forwards;
    }

    .favorites-section .shop-item .lower-content h3,
    .favorites-section .shop-item .lower-content h3 a {
        color: var(--coffee-brown-title) !important;
        font-weight: 600;
        margin-bottom: 5px;
    }

    .favorites-section .shop-item .lower-content h3 a:hover {
        color: var(--coffee-brown) !important;
    }

    .favorites-section .shop-item .category {
        font-size: 0.85em;
        color: #777;
        margin-bottom: 4px;
    }

    .favorites-section .shop-item .text {
        font-size: 0.9em;
        color: #444;
        line-height: 1.4em;
        margin-bottom: 5px;
    }

    .favorites-section .shop-item .price {
        margin-bottom: 10px;
        font-size: 1em;
        font-weight: bold;
        color: #000;
    }

    .favorites-section .price del {
        margin-right: 5px;
        color: #999;
        font-weight: normal;
    }

    /*================ STOCK INFO ================*/

    .favorites-section .stock-info {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-top: auto;
        margin-bottom: 10px;
    }

    .favorite-icon i {
        color: var(--coffee-brown);
        font-size: 18px;
        transition: transform 0.3s ease;
    }

    .favorite-icon i:hover {
        transform: scale(1.2);
    }

    /*================ EMPTY STATE ================*/

    .empty-favorites {
        text-align: center;
        padding: 60px 20px;
    }

    .empty-favorites h3 {
        margin-bottom: 20px;
        color: #444;
    }
</style>

<!--================ FAVORITES SECTION =================-->
<section class="favorites-section">

    <div class="auto-container">

        <!-- SECTION TITLE -->
        <div class="sec-title centered">
            <h2>Your Favorite Foods</h2>
            <div class="text">
                Quickly access your favorite dishes
            </div>
        </div>

        <div class="row clearfix">

            <?php if ($count == 0): ?>

                <!-- EMPTY FAVORITES -->
                <div class="col-12 empty-favorites">

                    <h3>You have no favorites yet.</h3>

                    <a href="menu.php"
                        class="theme-btn btn-style-one1 btn-sm">

                        Browse Menu

                    </a>

                </div>

            <?php else: ?>

                <?php while ($row = mysqli_fetch_array($res)): 
                    // Check availability using the inventory system
                    $is_available = menu_is_available($link, $row['id']);
                    $display_status = menu_get_display_status($link, $row['id']);
                ?>

                    <div class="shop-item col-lg-4 col-md-6 col-sm-12">

                        <div class="inner-box">

                            <!-- IMAGE -->
                            <div class="image">

                                <a href="coffee.php?id=<?php echo $row['id']; ?>">

                                    <img src="<?php echo "../admin/" . $row['menu_image']; ?>"
                                        alt="<?php echo htmlspecialchars($row['menu_name']); ?>">

                                </a>

                                <?php if ($display_status === 'unavailable' || $display_status === 'out_of_stock') { ?>

                                    <div style="
                                        position:absolute;
                                        top:10px;
                                        right:10px;
                                        background:#c30010;
                                        color:white;
                                        padding:3px 10px;
                                        border-radius:3px;
                                        font-weight:bold;
                                        z-index:10;">
                                        Unavailable
                                    </div>

                                <?php } ?>

                            </div>

                            <!-- CONTENT -->
                            <div class="lower-content">

                                <!-- TITLE -->
                                <h3>
                                    <a href="coffee.php?id=<?php echo $row['id']; ?>">

                                        <?php echo htmlspecialchars($row['menu_name']); ?>

                                    </a>
                                </h3>

                                <!-- CATEGORY -->
                                <div class="category">

                                    <?php echo htmlspecialchars($row['menu_category']); ?>

                                </div>

                                <!-- DESCRIPTION -->
                                <div class="text">

                                    <?php
                                    $description = htmlspecialchars($row['menu_description']);

                                    if (strlen($description) > 60) {
                                        echo substr($description, 0, 60) . "...";
                                    } else {
                                        echo $description;
                                    }
                                    ?>

                                </div>

                                <!-- PRICE -->
                                <div class="price">

                                    <?php if (
                                        $row['menu_discount_price'] > 0 &&
                                        $row['menu_discount_price'] < $row['menu_original_price']
                                    ): ?>

                                        <del>
                                            ₱<?php echo number_format($row['menu_original_price'], 2); ?>
                                        </del>

                                        ₱<?php echo number_format($row['menu_discount_price'], 2); ?>

                                    <?php else: ?>

                                        ₱<?php echo number_format($row['menu_original_price'], 2); ?>

                                    <?php endif; ?>

                                </div>

                                <!-- STOCK + FAVORITE -->
                                <div class="stock-info">

                                    <div>

                                        <?php if ($display_status === 'unavailable' || $display_status === 'out_of_stock'): ?>

                                            <span style="color:#c30010;font-weight:bold;">
                                                OUT OF STOCK
                                            </span>

                                        <?php else: ?>

                                            <span style="color:#28a745;font-weight:bold;">
                                                AVAILABLE
                                            </span>

                                        <?php endif; ?>

                                    </div>

                                    <!-- FAVORITE ICON -->
                                    <div class="favorite-icon">

                                        <a href="toggle_favorite.php?menu_id=<?php echo $row['id']; ?>&redirect_url=favorites.php"
                                            title="Remove from Favorites">

                                            <i class="fas fa-heart"></i>

                                        </a>

                                    </div>

                                </div>

                                <!-- BUTTON -->
                                <div class="mt-2 text-center">

                                    <a href="coffee.php?id=<?php echo $row['id']; ?>"
                                        class="theme-btn btn-style-one1 btn-sm">

                                        Order Now

                                    </a>

                                </div>

                            </div>
                        </div>
                    </div>

                <?php endwhile; ?>

            <?php endif; ?>

        </div>
    </div>
</section>
<!--================ END FAVORITES SECTION =================-->

<?php include 'footer.php'; ?>