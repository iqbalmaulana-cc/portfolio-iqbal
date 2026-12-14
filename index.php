<?php
require_once __DIR__ . '/includes/koneksi.php';

$achievementData = false;
$achievementQueryFailed = !($mysqli instanceof mysqli);
if ($mysqli instanceof mysqli) {
	try {
		$achievementData = $mysqli->query('SELECT id, file_path, header, paragraph FROM achievement ORDER BY id ASC');
		$achievementQueryFailed = $achievementData === false;
		if ($achievementQueryFailed) {
			error_log('Query achievement gagal: ' . $mysqli->error);
		}
	} catch (mysqli_sql_exception $exception) {
		error_log('Query achievement gagal: ' . $exception->getMessage());
		$achievementQueryFailed = true;
	}
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link rel="icon" type="image/x-icon" href="assets/favicon/favicon.ico">
	<link rel="icon" type="image/png" sizes="16x16" href="assets/favicon/favicon-16x16.png">
	<link rel="icon" type="image/png" sizes="32x32" href="assets/favicon/favicon-32x32.png">
	<link rel="apple-touch-icon" sizes="180x180" href="assets/favicon/apple-touch-icon.png">
	<link rel="manifest" href="assets/favicon/site.webmanifest">
	<title>Portfolio | Iqbal Maulana Alfiqi</title>
	
	<!-- Tautan font -->
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&family=Libertinus+Sans:ital,wght@0,400;0,700;1,400&family=Space+Grotesk:wght@300;400;500;600;700&display=swap" rel="stylesheet">

	<!-- Tautan gaya -->
	<link rel="stylesheet" href="css/style.css">
	<link rel="stylesheet" href="css/responsive.css">
</head>
<body>
	<header class="header" id="header">
		<nav class="nav" aria-label="Navigasi utama">
			<a href="#home" class="nav-brand">
				<div class="nav-brand-text">
					<h4>
						<span class="accent">Portfolio</span>
					</h4>
					<p>Iqbal Maulana Alfiqi</p>
				</div>
			</a>
			
			<!-- Tombol hamburger / menu (hanya tampil di layar kecil) -->
			<button class="nav-toggle" id="navToggle" aria-label="Buka menu" aria-controls="navMenu" aria-expanded="false">
				<span></span><span></span><span></span>
			</button>
			
			<!-- Menu navigasi -->
			<ul class="nav-menu" id="navMenu">
				<li><a href="#home" class="nav-link">Home</a></li>
				<li><a href="#about" class="nav-link">About</a></li>
				<li><a href="#achievements" class="nav-link">Achievements</a></li>
				<li><a href="#gallery" class="nav-link">Gallery</a></li>
				<li><a href="#contact" class="nav-link">Contact</a></li>
			</ul>
		</nav>
	</header>
	<main>
	
		<!-- ======== BERANDA ======== -->
		
		<section class="hero" id="home">
			<div class="container">
				<div class="hero-content">
					<p class="chapter-label reveal"><span>Chapter 1</span><span>Home</span></p>
				
					<!-- Teks utama dan paragraf pembuka -->
					<h1 class="reveal">
						The Art of<br><i><span class="accent">Being Seen</span></i>
					</h1>
					<p class="reveal">
						Pekerja kreatif dan kreator konten yang berfokus pada pengembangan merek dan strategi konten, 
						serta mahir memanfaatkan AI sebagai asisten.
					</p>

					<!-- Tombol tambahan di beranda -->
					<div class="hero-buttons reveal">
						<a href="#about" class="btn btn-profile">Lihat Profil</a>
						<a href="#gallery" class="btn btn-gallery">Koleksi Galeri</a>
					</div>
				</div>
				<img class="hero-image reveal" src="assets/images/hero-image.webp" alt="Tampilan unggahan Instagram pada ponsel">
			</div>
		</section>
		
		<!-- ======== TENTANG ======== -->
		
		<section class="about" id="about">
			<div class="container">
				<p class="chapter-label reveal"><span>Chapter 2</span><span>About Me</span></p>
			
				<div class="about-border reveal">
					<div class="about-img">
						<!-- Foto Profil -->
						<img src="assets/images/profile-picture.webp" alt="Photo Profile">
					</div>
					<div>
						<!-- Paragraf Inti -->
						<h3><span class="accent">Salam Kenal,</span></h3>
						<h2>Iqbal Maulana Alfiqi_</h2>
						<p>
							Seorang pemuda yang memiliki ketertarikan dalam dunia teknologi dan industri kreatif, 
							Juga seorang santri dari MA Ibnu Abbas As Salafy yang berlandaskan pemahaman Ahlussunnah. 
							Di samping menjalani pendidikan, kami belajar bagaimana membuat konten yang efektif di media 
							sosial sebagai langkah untuk mengembangkan diri menjadi kreator konten profesional. Kami juga 
							terus mengasah keterampilan dalam berbagai software kreatif profesional.
						</p>
					</div>
				</div>
				
				<!-- Pengalaman Selama Ini -->
				<div class="block reveal experience-block">
					<h3 class="block-title reveal">Pengalaman & Keahlian</h3>
					<ol class="exp-timeline" data-stagger>
						<li class="exp-timeline-item" data-stagger-item>
							<h3>Web Designer &amp; Manager</h3>
							<ul><li>Desainer dan Pengelola <i>Website</i> Organisasi Ilaikum Magazine.</li></ul>
						</li>
						<li class="exp-timeline-item" data-stagger-item>
							<h3>IT Coordinator</h3>
							<ul><li>Koordinator Divisi IT Perpustakaan Ibnu Abbas As Salafy.</li></ul>
						</li>
						<li class="exp-timeline-item" data-stagger-item>
							<h3>Deputy Head of Media Division</h3>
							<ul><li>Wakil Divisi Media Organisasi Santri Pondok Pesantren Ibnu Abbas.</li></ul>
						</li>
						<li class="exp-timeline-item" data-stagger-item>
							<h3>Creative &amp; Programming Skills</h3>
							<ul><li>Keterampilan dalam Menggunakan <i>software</i> CorelDRAW dan Pemrograman <i>Website</i>.</li></ul>
						</li>
					</ol>
				</div>
				
				<!-- ===== Perangkat Lunak Kreatif yang Dikuasai ===== -->
				<div class="skills reveal software-skills">
					<div class="reveal software-tools-content">
						<div class="soft-carousel" data-soft-carousel>
							<h3 class="block-title reveal">What I Use?</h3>
							<p class="sub-line">Creative Tools</p>
							<button class="soft-carousel-control" type="button" data-soft-carousel-prev aria-label="Kartu sebelumnya" aria-controls="creativeToolsTrack" disabled>&larr;</button>
							<div class="soft-img" id="creativeToolsTrack" data-soft-carousel-track tabindex="0" aria-label="Creative Tools">
								<article class="soft-border" aria-label="1 dari 5: Affinity by Canva">
									<div class="soft-ui-frame">
										<img class="soft-ui-image" src="assets/images/affinity.ui.jpg" alt="Tampilan antarmuka Affinity">
									</div>
									<div class="soft-tool-details">
										<img class="soft-logo" src="assets/icons/affinity.png" alt="">
										<p>
											Affinity by Canva sebagai software desain vektor, photo editing dan layout design standar professional.
										</p>
									</div>
								</article>
								<article class="soft-border" aria-label="2 dari 5: CorelDRAW">
									<div class="soft-ui-frame">
										<img class="soft-ui-image" src="assets/images/coreldraw-ui.jpg" alt="Tampilan antarmuka CorelDRAW">
									</div>
									<div class="soft-tool-details">
										<img class="soft-logo" src="assets/icons/coreldraw.png" alt="">
										<p>
											CorelDRAW sebagai software desain vektor yang sering digunakan dalam dunia percetakan.
										</p>
									</div>
								</article>
								<article class="soft-border" aria-label="3 dari 5: Adobe Lightroom">
									<div class="soft-ui-frame">
										<img class="soft-ui-image" src="assets/images/lightroom-ui.jpg" alt="Tampilan antarmuka Adobe Lightroom">
									</div>
									<div class="soft-tool-details">
										<img class="soft-logo" src="assets/icons/adobe-lightroom.png" alt="">
										<p>
											Adobe Lightroom digunakan untuk photo editing, sangat populer di kalangan fotografer.
										</p>
									</div>
								</article>
								<article class="soft-border" aria-label="4 dari 5: Snapseed">
									<div class="soft-ui-frame">
										<img class="soft-ui-image" src="assets/images/snapseed-ui.jpg" alt="Tampilan antarmuka Snapseed">
									</div>
									<div class="soft-tool-details">
										<img class="soft-logo" src="assets/icons/snapseed.png" alt="">
										<p>
											Snapseed adalah aplikasi photo editing yang dikembangkan oleh Google, alternatif gratis untuk Adobe Lightroom (OTW).
										</p>
									</div>
								</article>
								<article class="soft-border" aria-label="5 dari 5: DaVinci Resolve">
									<div class="soft-ui-frame">
										<img class="soft-ui-image" src="assets/images/davinci-ui.jpg" alt="Tampilan antarmuka DaVinci Resolve">
									</div>
									<div class="soft-tool-details">
										<img class="soft-logo" src="assets/icons/davinci-resolve.png" alt="">
										<p>
											DaVinci Resolve digunakan oleh <i>Colorists</i> dan standar editing dalam film.
										</p>
									</div>
								</article>
							</div>
							<button class="soft-carousel-control" type="button" data-soft-carousel-next aria-label="Kartu berikutnya" aria-controls="creativeToolsTrack">&rarr;</button>
							<div class="soft-carousel-pagination" data-soft-carousel-pagination role="group" aria-label="Pilih kartu Creative Tools"></div>
						</div>
					</div>
				</div>
			</div>

			<!-- ===== AI dan Alur Kerja ===== -->
			<div class="ai-bg skills reveal">
				<div class="container">
					<div class="reveal">
						<p class="sub-line">AI & Workflow</p>
						<div class="ai-marquee" data-ai-marquee>
							<div class="ai-marquee-track">
								<div class="ai-img">
									<span class="ai-logo ai-logo-chatgpt" role="img" aria-label="ChatGPT"></span>
									<span class="ai-logo ai-logo-claude" role="img" aria-label="Claude"></span>
									<span class="ai-logo ai-logo-gemini" role="img" aria-label="Gemini"></span>
									<span class="ai-logo ai-logo-perplexity" role="img" aria-label="Perplexity"></span>
									<span class="ai-logo ai-logo-notebooklm" role="img" aria-label="NotebookLM"></span>
								</div>
								<div class="ai-img" aria-hidden="true">
									<span class="ai-logo ai-logo-chatgpt"></span>
									<span class="ai-logo ai-logo-claude"></span>
									<span class="ai-logo ai-logo-gemini"></span>
									<span class="ai-logo ai-logo-perplexity"></span>
									<span class="ai-logo ai-logo-notebooklm"></span>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
		</section>
		
		<!-- ======== PENCAPAIAN ======== -->
		
		<section class="achievement-section" id="achievements">
			<div class="container">
				<p class="chapter-label reveal"><span>Chapter 3</span><span>Achievements</span></p>
				<div class="achievement-list" data-stagger>
					<?php if ($achievementData instanceof mysqli_result && $achievementData->num_rows > 0): ?>
						<?php while ($achievement = $achievementData->fetch_assoc()): ?>
							<?php $achievementId = (int) $achievement['id']; ?>
							<article class="achievement-card" data-stagger-item>
								<div class="achievement-image">
									<button class="image-preview-trigger" type="button" data-image-preview aria-haspopup="dialog" aria-label="Buka pratinjau: <?php echo htmlspecialchars($achievement['header'], ENT_QUOTES, 'UTF-8'); ?>">
										<img src="<?php echo htmlspecialchars($achievement['file_path'], ENT_QUOTES, 'UTF-8'); ?>"
											alt="<?php echo htmlspecialchars($achievement['header'], ENT_QUOTES, 'UTF-8'); ?>"
											loading="lazy">
									</button>
								</div>
								<div class="achievement-text">
									<h2><?php echo htmlspecialchars($achievement['header'], ENT_QUOTES, 'UTF-8'); ?></h2>
									<p class="achievement-description" id="achievement-description-<?php echo $achievementId; ?>">
										<?php echo nl2br(htmlspecialchars($achievement['paragraph'], ENT_QUOTES, 'UTF-8')); ?>
									</p>
									<button class="achievement-details" type="button" aria-controls="achievement-description-<?php echo $achievementId; ?>" aria-expanded="false" hidden>Details</button>
								</div>
							</article>
						<?php endwhile; ?>
					<?php elseif ($achievementQueryFailed): ?>
						<p class="achievement-empty">Data pencapaian belum dapat dimuat saat ini.</p>
					<?php else: ?>
						<p class="achievement-empty">Belum ada data pencapaian.</p>
					<?php endif; ?>

					<!-- Pola pikir pekerja kreatif -->
					<blockquote class="achievement-mindset reveal">
						<p>
							Dalam pembuatan sebuah desain, visual yang menarik bukan sebagai patokan bahwa desain tersebut baik,
							sebuah desain harus mampu mempresentasikan ciri khas identitas dari sebuah brand.
						</p>
					</blockquote>
				</div>
			</div>
		</section>
		
		<!-- ======== GALERI ======== -->
		<section class="gallery-section" id="gallery">
			<div class="container">
				<p class="chapter-label reveal"><span>Chapter 4</span><span>My Gallery</span></p>
				<div class="gallery-heading">
					<div class="gallery-sort reveal">
						<button class="gallery-sort-toggle" type="button" data-gallery-sort-toggle aria-controls="gallerySortMenu" aria-expanded="false" aria-label="Sortir galeri berdasarkan kategori dan orientasi">
							<span>Sort</span>
							<span class="chevron" aria-hidden="true"></span>
						</button>
						<div class="gallery-sort-menu" id="gallerySortMenu" data-gallery-sort-menu role="group" aria-label="Filter galeri berdasarkan orientasi dan kategori" hidden>
							<button class="gallery-sort-option" type="button" data-gallery-sort="portrait" data-gallery-sort-by="orientation" aria-pressed="false">Portrait</button>
							<button class="gallery-sort-option" type="button" data-gallery-sort="design" data-gallery-sort-by="category" aria-pressed="false">Design</button>
							<button class="gallery-sort-option" type="button" data-gallery-sort="landscape" data-gallery-sort-by="orientation" aria-pressed="false">Landscape</button>
							<button class="gallery-sort-option" type="button" data-gallery-sort="photography" data-gallery-sort-by="category" aria-pressed="false">Photography</button>
						</div>
					</div>
				</div>
			</div>
			<?php
			require_once __DIR__ . '/includes/koneksi.php';
			$galeri = false;
			// Pastikan kegagalan database tidak memutus pemuatan footer dan script animasi
			if ($mysqli instanceof mysqli) {
				try {
					$galeri = $mysqli->query('SELECT id, file_path, kategori, orientasi, sumber_edit FROM gallery ORDER BY id DESC');
				} catch (mysqli_sql_exception $exception) {
					error_log('Query galeri gagal: ' . $exception->getMessage());
					$galeri = false;
				}
			}
			?>
			<div class="gallery-grid" data-stagger>
				<?php if ($galeri && $galeri->num_rows > 0): ?>
					<?php while ($item = $galeri->fetch_assoc()): ?>
						<article class="gallery-card" data-stagger-item data-gallery-category="<?php echo htmlspecialchars($item['kategori'], ENT_QUOTES, 'UTF-8'); ?>" data-orientasi="<?php echo htmlspecialchars($item['orientasi'], ENT_QUOTES, 'UTF-8'); ?>">
							<div class="gallery-image">
								<button class="image-preview-trigger" type="button" data-image-preview aria-haspopup="dialog" aria-label="Buka pratinjau karya <?php echo htmlspecialchars($item['kategori'] . ' ' . $item['orientasi'], ENT_QUOTES, 'UTF-8'); ?>">
									<img src="<?php echo htmlspecialchars($item['file_path'], ENT_QUOTES, 'UTF-8'); ?>"
										alt="<?php echo htmlspecialchars($item['kategori'] . ' ' . $item['orientasi'], ENT_QUOTES, 'UTF-8'); ?>"
										loading="lazy">
								</button>
							</div>
							<div class="gallery-card-content">
								<p class="gallery-category"><?php echo htmlspecialchars($item['kategori']); ?></p>
							</div>
						</article>
					<?php endwhile; ?>
				<?php else: ?>
					<p class="gallery-empty">Belum ada data galeri.</p>
				<?php endif; ?>
				<?php if ($galeri && $galeri->num_rows > 0): ?>
					<p class="gallery-empty" data-gallery-no-results hidden>Tidak ada karya yang cocok dengan filter.</p>
				<?php endif; ?>
			</div>
		</section>
		
		<section class="footer-contact contact-section container" id="contact">
			<p class="chapter-label reveal"><span>Chapter 5</span><span>Contact Me</span></p>
			<h2 class="contact-heading reveal"><span class="accent">Mulai</span> dengan percakapan</h2>
			<p class="contact-description reveal">Terbuka untuk pertanyaan, proyek, dan ajakan kolaborasi.</p>
			<div class="contact-buttons reveal">
				<a class="contact-button" href="https://wa.link/w0b5mo">
					<img src="assets/icons/whatsapp.svg" alt="" aria-hidden="true">
					<span>WhatsApp Message</span>
				</a>
				<a class="contact-button" href="https://www.instagram.com/iqbalimauls/#">
					<img src="assets/icons/instagram.svg" alt="" aria-hidden="true">
					<span>Instagram DM</span>
				</a>
				<a class="contact-button" href="mailto:imaulanaalfiqi@gmail.com">
					<img src="assets/icons/gmail.svg" alt="" aria-hidden="true">
					<span>Gmail message</span>
				</a>
			</div>
		</section>
	</main>
	<footer class="site-footer">
		<div class="container footer-content">
			<div class="footer-main">
				<p class="footer-tagline">
					<span>Let's Create</span> Something Meaningful.
				</p>
				<p class="footer-description">
					Have a project in mind? Let's connect and create something great together.
				</p>
			</div>
			<div class="footer-meta">
				<p>&copy; 2026 Iqbal Maulana Alfiqi. All rights reserved.</p>
				<p>Built with PHP, MySQL, CSS, JavaScript.</p>
			</div>



			<!-- Tombol kecil menuju halaman login admin -->
			<div class="footer-admin">
				<a class="footer-admin-btn" href="admin/index.php">Login Admin</a>
			</div>
		</div>
	</footer>
	<dialog class="image-preview-dialog" id="imagePreviewDialog" aria-label="Pratinjau gambar">
		<button class="image-preview-close" type="button" aria-label="Tutup pratinjau">Tutup</button>
		<img class="image-preview-content" id="imagePreviewContent" alt="">
	</dialog>
	<script src="js/script.js"></script>
	<script src="js/site-motion.js"></script>
</body>
</html>
