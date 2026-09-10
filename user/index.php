<?php
include 'header.php';
require_once __DIR__ . '/../includes/menu_inventory.php';
menu_inventory_ensure_schema($link);
?>

<!--================Slider Area =================-->
<style>
    /* Remove the shadow gradient below the header */
    .main-header .header-upper:after {
        display: none !important;
    }

    /* Slider Text Visibility Fix */
    .main_slider_area .tp-caption.sm_text {
        color: #fff !important;
        font-size: 24px !important;
        font-weight: 400 !important;
        text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.5) !important;
        z-index: 10 !important;
    }

    .main_slider_area .tp-caption.first_text {
        color: #fff !important;
        font-size: 72px !important;
        font-weight: 700 !important;
        text-shadow: 3px 3px 6px rgba(0, 0, 0, 0.6) !important;
        z-index: 10 !important;
        line-height: 1.2 !important;
    }

    .main_slider_area .tp-caption.third_text {
        color: #fff !important;
        font-size: 20px !important;
        font-weight: 400 !important;
        text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.5) !important;
        z-index: 10 !important;
        max-width: 600px !important;
        line-height: 1.6 !important;
    }

    .main_slider_area .tp-caption.slider_button {
        z-index: 10 !important;
    }

    .main_slider_area .slider_bg {
        position: relative;
        min-height: 680px;
    }

    /* Responsive text sizes */
    @media (max-width: 992px) {
        .main_slider_area .tp-caption.first_text {
            font-size: 48px !important;
        }
        .main_slider_area .tp-caption.sm_text {
            font-size: 18px !important;
        }
        .main_slider_area .tp-caption.third_text {
            font-size: 16px !important;
        }
    }

    @media (max-width: 767px) {
        .main_slider_area .tp-caption.first_text {
            font-size: 36px !important;
        }
        .main_slider_area .tp-caption.sm_text {
            font-size: 16px !important;
        }
        .main_slider_area .tp-caption.third_text {
            font-size: 14px !important;
        }
    }
</style>

<section class="main_slider_area slider_bg">
    <div id="main_slider" class="rev_slider" data-version="5.3.1.6">
        <ul>
            <li data-index="rs-1587" data-transition="fade">

                <!-- MAIN IMAGE -->
                <img src="assets/images/main-slider/1.jpg" alt=""
                    data-bgposition="center center"
                    data-bgfit="cover"
                    data-bgrepeat="no-repeat"
                    class="rev-slidebg">

                <div class="slider_text_box">

                    <!-- Welcome Text -->
                    <div class="tp-caption tp-resizeme sm_text"
                        data-x="['left','left','left','15','15']"
                        data-y="['top','top','top','top']"
                        data-voffset="['165','165','165','195','195']"
                        data-frames='[{"delay":500,"speed":1000,"frame":"0","from":"y:-50px;opacity:0;","to":"o:1;","ease":"Power3.easeInOut"}]'>
                        Welcome to
                    </div>

                    <!-- Main Heading -->
                    <div class="tp-caption tp-resizeme first_text"
                        data-x="['left','left','left','15','15']"
                        data-y="['top','top','top','top']"
                        data-voffset="['230','230','230','240','240']"
                        data-frames='[{"delay":800,"speed":1000,"frame":"0","from":"y:-50px;opacity:0;","to":"o:1;","ease":"Power3.easeInOut"}]'>
                        Driftwood Coffee
                    </div>

                    <!-- Subtitle -->
                    <div class="tp-caption tp-resizeme third_text"
                        data-x="['left','left','left','15','15']"
                        data-y="['top','top','top','top']"
                        data-voffset="['320','320','320','300','300']"
                        data-frames='[{"delay":1100,"speed":1000,"frame":"0","from":"y:50px;opacity:0;","to":"o:1;","ease":"Power3.easeInOut"}]'>
                        Made with love, served with warmth. Good coffee, good vibes.
                    </div>

                    <!-- Button -->
                    <div class="tp-caption tp-resizeme slider_button"
                        data-x="['left','left','left','15','15']"
                        data-y="['top','top','top','top']"
                        data-voffset="['480','480','480','440','455']"
                        data-frames='[{"delay":1400,"speed":1000,"frame":"0","from":"y:50px;opacity:0;","to":"o:1;","ease":"Power3.easeInOut"}]'>

                        <a class="theme-btn btn-style-two" href="menu.php">
                            EXPLORE MENU
                        </a>
                    </div>

                    <!-- Slider Image -->
                    <div class="tp-caption tp-resizeme"
                        data-x="['right','right','right','left']"
                        data-hoffset="['-145','-145','0','0']"
                        data-y="['top','top','top','top']"
                        data-voffset="['115','115','170','50']"
                        data-frames='[{"delay":1700,"speed":1500,"frame":"0","from":"x:200px;opacity:0;","to":"o:1;","ease":"Power3.easeInOut"}]'>

                        <img src="assets/images/main-slider/headliner.png" alt=""
                            data-ww="['591px','500px','400px','200px']"
                            data-hh="['447px','400px','310px','150px']">
                    </div>

                </div>
            </li>
        </ul>
    </div>
</section>
<!--================End Slider Area =================-->

<!--================ Featured Menu =================-->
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

    /* ================= BUTTONS ================= */

    .theme-btn.btn-style-one1,
    .theme-btn.btn-style-two {
        background-color: var(--coffee-brown) !important;
        color: #fff !important;
        border: 2px solid var(--coffee-brown) !important;
        border-radius: 5px;
        font-weight: 600;
        transition: all 0.4s ease, transform 0.3s ease;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        box-shadow: 0 6px 14px var(--coffee-shadow);
    }

    /* SAME SIZE AS menu.php */
    .theme-btn.btn-style-one1.btn-sm {
        padding: 5px 15px;
        font-size: 12px;
        width: auto;
    }

    .theme-btn.btn-style-two {
        padding: 10px 25px;
    }

    .theme-btn.btn-style-one1:hover,
    .theme-btn.btn-style-two:hover {
        background-color: #fff !important;
        color: var(--coffee-brown) !important;
        border-color: var(--coffee-brown) !important;
        box-shadow: 0 10px 22px var(--coffee-shadow-hover);
        transform: scale(1.05) translateY(-3px);
    }

    /* ================= SECTION TITLE ================= */

    .featured-section .sec-title h2 {
        color: var(--coffee-brown-title);
    }

    /* ================= CARD ================= */

    .shop-item .inner-box {
        background: #fff;
        overflow: hidden;
        height: 450px;
        display: flex;
        flex-direction: column;
        border-radius: 12px;
        transition: all 0.4s ease;
        margin-bottom: 20px;
        box-shadow:
            0 10px 20px rgba(0, 0, 0, 0.12),
            0 6px 6px rgba(0, 0, 0, 0.10);
    }

    .shop-item .inner-box:hover {
        transform: scale(1.05) translateY(-6px);
        box-shadow:
            0 20px 40px rgba(0, 0, 0, 0.25),
            0 10px 15px rgba(0, 0, 0, 0.15);
    }

    .shop-item .image {
        height: 250px;
        overflow: hidden;
        position: relative;
    }

    .shop-item .image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.5s ease;
    }

    .shop-item .inner-box:hover .image img {
        transform: scale(1.1);
    }

    .shop-item .lower-content {
        flex: 1;
        display: flex;
        flex-direction: column;
        padding: 12px;
    }

    .shop-item .lower-content h3,
    .shop-item .lower-content h3 a {
        color: var(--coffee-brown-title) !important;
        font-weight: 600;
    }

    .shop-item .lower-content h3 a:hover {
        color: var(--coffee-brown) !important;
    }

    .shop-item .text {
        font-size: 0.9em;
        color: #444;
        margin-bottom: 5px;
    }

    .shop-item .price {
        margin-bottom: 10px;
        font-size: 1em;
        font-weight: bold;
        color: #000;
    }

    .shop-item .price del {
        margin-right: 5px;
        color: #999;
        font-weight: normal;
    }

    .stock-info {
        font-size: 0.85em;
        font-weight: bold;
    }

    .sticky-header {
        z-index: 999 !important;
    }
</style>

<section class="featured-section">
    <div class="auto-container">

        <!-- Section Title -->
        <div class="sec-title centered">
            <h2>Featured Menu Items</h2>
            <div class="text">Try our most popular menu items</div>
        </div>

        <div class="row clearfix">

            <?php
            $res = mysqli_query($link, "SELECT * FROM menu ORDER BY RAND() LIMIT 6");

            while ($row = mysqli_fetch_array($res)) {
                // Check availability using the inventory system
                $is_available = menu_is_available($link, $row['id']);
                $display_status = menu_get_display_status($link, $row['id']);
                
                $discount = false;

                if (
                    $row["menu_discount_price"] < $row["menu_original_price"]
                    && $row["menu_discount_price"] > 0
                ) {
                    $discount = true;
                }
            ?>

                <div class="shop-item col-lg-4 col-md-6 col-sm-12">

                    <div class="inner-box">

                        <!-- IMAGE -->
                        <div class="image">

                            <a href="coffee.php?id=<?php echo $row['id']; ?>">
                                <img src="<?php echo "../admin/" . $row['menu_image']; ?>" alt="">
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

                            <h3>
                                <a href="coffee.php?id=<?php echo $row['id']; ?>">
                                    <?php echo $row['menu_name']; ?>
                                </a>
                            </h3>

                            <div class="text">
                                <?php echo substr($row['menu_description'], 0, 60) . '...'; ?>
                            </div>

                            <!-- PRICE -->
                            <div class="price">

                                <?php if ($discount) { ?>

                                    <del>
                                        ₱<?php echo number_format($row['menu_original_price'], 2); ?>
                                    </del>

                                    ₱<?php echo number_format($row['menu_discount_price'], 2); ?>

                                <?php } else { ?>

                                    ₱<?php echo number_format($row['menu_original_price'], 2); ?>

                                <?php } ?>

                            </div>

                            <!-- STOCK -->
                            <div class="stock-info">

                                <?php if ($display_status === 'unavailable' || $display_status === 'out_of_stock') { ?>

                                    <span style="color:#c30010;">
                                        OUT OF STOCK
                                    </span>

                                <?php } else { ?>

                                    <span style="color:#28a745;">
                                        AVAILABLE
                                    </span>

                                <?php } ?>

                            </div>

                            <!-- BUTTON -->
                            <?php if ($is_available) { ?>

                                <div class="mt-3 text-center">

                                    <a href="coffee.php?id=<?php echo $row['id']; ?>"
                                        class="theme-btn btn-style-one1 btn-sm">

                                        Order Now

                                    </a>

                                </div>

                            <?php } ?>

                        </div>
                    </div>
                </div>

            <?php } ?>

        </div>

        <!-- VIEW ALL BUTTON -->
        <div class="text-center mt-4">
            <a href="menu.php" class="theme-btn btn-style-two">
                View All
            </a>
        </div>

    </div>
</section>
<!--================ End Featured Menu =================-->

<?php include 'footer.php'; ?>