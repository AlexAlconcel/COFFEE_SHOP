<?php
include 'header.php';
?>

<style>
/* Remove background from images column */
.about-section-two .images-column .inner-column {
    background: none !important;
    padding: 0 !important;
    box-shadow: none !important;
}

.about-image {
    display: flex;
    justify-content: center;
    align-items: center;
    height: 100s%;
    min-height: 600px;
}

.about-image img {
    width: 300%;
    max-width: 720px;
    height: auto;
    object-fit: contain;
    border-radius: 20px;
    /* soft shadow */
    filter: drop-shadow(0 10px 25px rgba(0,0,0,0.18));
    /* smooth animation */
    transition: 0.4s ease;
}

.about-image img:hover {
    transform: scale(1.02);
}

/* Ensure the images column has no background */
.about-section-two .images-column {
    background: transparent !important;
}

/* Match the content column height */
.about-section-two .row {
    align-items: center;
}
</style>

		<!-- Page Title -->
		<section class="page-title" style="background-image: url(assets/images/background/11.jpg)">
			<div class="auto-container">
				<h1>About Us</h1>
				<ul class="bread-crumb clearfix">
					<li><a href="index.php">Home</a></li>
					<li>About Us</li>
				</ul>
			</div>
		</section>
		<!-- End Page Title -->

		<!-- About Section Two -->
		<section class="about-section-two">
			<div class="auto-container">
				<div class="row clearfix">

					<!-- Content Column -->
					<div class="content-column col-lg-7 col-md-12 col-sm-12">
						<div class="inner-column">
							<h2>Some Words About Us <br> & Our Coffee Shop </h2>
							<div class="text" style="text-align: justify;">
								About Us

								Welcome to <strong>Driftwood Coffee</strong>, your cozy neighborhood café located in the heart of Barangay Biga, Silang, Cavite. Inspired by the warmth of good conversations and the comfort of freshly brewed coffee, Driftwood Coffee was created as a place where people can slow down, relax, and feel at home.

								At Driftwood Coffee, we believe that every cup tells a story. From carefully selected coffee beans to handcrafted beverages and freshly prepared food, we are committed to serving quality products made with passion and care. Whether you’re starting your morning, catching up with friends, studying, or simply taking a break from a busy day, our café is designed to give you a calm and welcoming experience.

								Our shop combines a rustic and modern atmosphere inspired by nature and the laid-back charm of driftwood — simple, timeless, and comforting. We aim to create not only great coffee but also meaningful moments for every customer who walks through our doors.

								More than just a coffee shop, Driftwood Coffee is a community space where locals, students, travelers, and coffee lovers can connect and unwind. As we continue to grow, we remain dedicated to providing excellent service, delicious drinks, and a relaxing environment that keeps our guests coming back.

								Come visit us at Driftwood Coffee — where every sip feels like home.
							</div>


						</div>
					</div>

					<!-- Images Column -->
					<div class="images-column col-lg-5 col-md-12 col-sm-12">
						<div class="inner-column">
							<div class="about-image">
								<img src="assets/images/driftwood-about.png" alt="Driftwood Coffee">
							</div>
						</div>
					</div>

				</div>
			</div>
		</section>
		<!-- End About Section Two -->


		<!-- Testimonial Section Two -->
		<section class="testimonial-section-two" style="background-image:url(assets/images/background/13.jpg)">
			<div class="auto-container">
				<div class="inner-container">
					<div class="sec-title light">
						<h2>What our Client Says</h2>
					</div>
					<div class="single-item-carousel owl-carousel owl-theme">
						<?php
						// Get top reviews from the database
						$reviews_query = "SELECT r.*, u.name as reviewer_name, u.profile_image, f.menu_name 
                                        FROM reviews r 
                                        INNER JOIN users u ON r.user_id = u.id 
                                        INNER JOIN menu f ON r.menu_id = f.id 
                                        WHERE r.rating >= 4 
                                        ORDER BY r.created_at DESC LIMIT 5";
						$reviews_result = mysqli_query($link, $reviews_query);
						
						if(mysqli_num_rows($reviews_result) > 0) {
							while($review = mysqli_fetch_assoc($reviews_result)) {
						?>
						<div class="testimonial-block-two">
							<div class="inner-box">
								<div class="image-box">
									<div class="image">
										<?php if (!empty($review['profile_image']) && file_exists('../' . $review['profile_image'])) { ?>
											<img src="<?php echo '../' . $review['profile_image']; ?>" alt="<?php echo htmlspecialchars($review['reviewer_name']); ?>" style="width: 80px; height: 80px; object-fit: cover; border-radius: 50%;" />
										<?php } else { ?>
											<div style="width: 80px; height: 80px; background-color: #e0e0e0; border-radius: 50%; object-fit: cover; display: flex; justify-content: center; align-items: center;">
												<i class="fas fa-user" style="font-size: 40px; color: #999;"></i>
											</div>
										<?php } ?>
									</div>
								</div>
								<div class="text">
									<?php echo htmlspecialchars($review['review_text']); ?>
									<p class="food-name mt-2"><em>Review for: <?php echo htmlspecialchars($review['menu_name']); ?></em></p>
									<div class="rating mt-2">
										<?php 
										for($i = 1; $i <= 5; $i++) {
											if($i <= $review['rating']) {
												echo '<i class="fa fa-star text-warning"></i>';
											} else {
												echo '<i class="far fa-star text-warning"></i>';
											}
										}
										?>
									</div>
								</div>
								<div class="quote-icon">
									<span class="icon fa fa-quote-left"></span>
								</div>
								<div class="author">- <?php echo htmlspecialchars($review['reviewer_name']); ?></div>
							</div>
						</div>
						<?php
							}
						} else {
						?>
						<div class="testimonial-block-two">
							<div class="inner-box">
								<div class="image-box">
									<div class="image"><img src="assets/images/resource/author-2.jpg" alt="" /></div>
								</div>
								<div class="text">We're waiting for our first reviews! Order now and be the first to share your experience with our delicious food.</div>
								<div class="quote-icon">
									<span class="icon fa fa-quote-left"></span>
								</div>
								<div class="author">- Driftwood Coffee Team</div>
							</div>
						</div>
						<?php } ?>
					</div>
				</div>
			</div>
		</section>
		<!-- Services Section -->
		<section class="services-section style-two">
			<div class="auto-container">
				<div class="row clearfix">

					<!-- Service Block -->
					<div class="service-block col-lg-3 col-md-6 col-sm-12">
						<div class="inner-box">
							<div class="icon-box">
								<img src="assets/images/resource/service-1.png" alt="" />
							</div>
							<h6>Free shipping on <br> first order</h6>
							<div class="text">Sign up for updates and <br> get free shipping</div>
						</div>
					</div>

					<!-- Service Block -->
					<div class="service-block col-lg-3 col-md-6 col-sm-12">
						<div class="inner-box">
							<div class="icon-box">
								<img src="assets/images/resource/service-2.png" alt="" />
							</div>
							<h6>Best Taste <br> Guaranttee</h6>
							<div class="text">We use best ingredients to <br> cook the taste food.</div>
						</div>
					</div>

					<!-- Service Block -->
					<div class="service-block col-lg-3 col-md-6 col-sm-12">
						<div class="inner-box">
							<div class="icon-box">
								<img src="assets/images/resource/service-3.png" alt="" />
							</div>
							<h6>Variety of <br> Dishes</h6>
							<div class="text">We give variety of dishes, <br> deserts, and drinks</div>
						</div>
					</div>

					<!-- Service Block -->
					<div class="service-block col-lg-3 col-md-6 col-sm-12">
						<div class="inner-box">
							<div class="icon-box">
								<img src="assets/images/resource/service-4.png" alt="" />
							</div>
							<h6>25 Minites <br> Delivery</h6>
							<div class="text">We deliver your food at <br> your door that you order</div>
						</div>
					</div>

				</div>
			</div>
		</section>
		<!-- End Services Section -->

<?php include 'footer.php'; ?>
