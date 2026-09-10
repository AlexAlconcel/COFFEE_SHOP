<?php
include 'header.php';
?>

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
							<h2>Some Words About Us <br> & Our Fast Food</h2>
							<div class="text">
								<p>Leverage agile frameworks to provide a robust synopsis for high level overviews.
									Iterative approaches to corporate strategy foster collaborative thinking to further
									the overall value proposition. Organically grow the holistic world view of
									disruptive innovation via workplace diversity and empowerment.</p>
								<p>Bring to the table win-win survival strategies to ensure proactive domination. At the
									end of the day, going forward, a new normal that has evolved from generation X is on
									the runway heading towards a streamlined cloud solution. User generated content in
									real-time will have multiple touchpoints for offshoring. strategies to ensure
									proactive domination. At the end of the day, going forward, a new normal that has
									evolved from generation X is on the runway heading towards a streamlined cloud
									solution</p>
							</div>
						</div>
					</div>

					<!-- Images Column -->
					<div class="images-column col-lg-5 col-md-12 col-sm-12">
						<div class="inner-column">
							<div class="image">
								<img src="assets/images/resource/about-1.jpg" alt="" />
							</div>
							<div class="image-two">
								<img src="assets/images/resource/about-2.jpg" alt="" />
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