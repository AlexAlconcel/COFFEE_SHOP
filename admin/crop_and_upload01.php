<?php
session_start();
ini_set('memory_limit', '-1');
if(isset($_POST["image"]))
{
	$time_start = microtime(true);
	$data = $_POST["image"];
	$image_array_1 = explode(";", $data);
	$image_array_2 = explode(",", $image_array_1[1]);
	
	// Change extension to png to preserve transparency
	$imageName = md5(md5(time())).'.png';

	$str = implode('', preg_split('/\s*/', $image_array_2[1]));
	$data = base64_decode($str);

	$_SESSION["image_name01"] = $imageName;
	
	// Create a new image with white background
	if (function_exists('imagecreatefromstring')) {
		// Create source image from data
		$source = imagecreatefromstring($data);
		
		if ($source) {
			// Get dimensions
			$width = imagesx($source);
			$height = imagesy($source);
			
			// Create a new true color image with white background
			$white_background = imagecreatetruecolor($width, $height);
			
			// Fill with white
			$white = imagecolorallocate($white_background, 255, 255, 255);
			imagefill($white_background, 0, 0, $white);
			
			// Copy the original image onto the white background, preserving alpha
			imagealphablending($white_background, true);
			imagecopy($white_background, $source, 0, 0, 0, 0, $width, $height);
			
			// Save the new image with white background
			imagepng($white_background, "temp_photo/".$imageName);
			
			// Free memory
			imagedestroy($source);
			imagedestroy($white_background);
		}
	} else {
		// Fallback if GD library not available
		file_put_contents("temp_photo/".$imageName, $data);
	}
	?>
	<div style="background-color: white; display: inline-block; padding: 10px; border-radius: 8px; border: 1px solid #ddd; box-shadow: 0 2px 5px rgba(0,0,0,0.1);">
		<img src="temp_photo/<?php echo $imageName ?>?t=<?php echo time(); ?>" style="width: 230px; height: 230px; object-fit: contain; background-color: white; display: block;" onclick="document.getElementById('upload_image').click();">
	</div>
	<?php
}
?>