<?php
session_start();
include "../config/db.php";

// Image helper - ensures we don't get broken images
function getImagePath($imageName, $subfolder = '')
{
    $path = 'uploads/' . ($subfolder ? $subfolder . '/' : '') . $imageName;
    if (!empty($imageName) && file_exists($path)) {
        return $path;
    }
    return 'uploads/default.png'; // Make sure this file exists
}

// 1. Login check
if (!isset($_SESSION['email'])) {
    header("Location: login.php");
    exit();
}

// 2. Fetch stats
$musicCount = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM music"))['total'] ?? 0;
$videoCount = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM videos"))['total'] ?? 0;
$albumCount = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM albums"))['total'] ?? 0;
$userCount  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM users"))['total'] ?? 0;

// 3. Fetch Latest Uploads
$musicList = mysqli_query($conn, "SELECT cover_image FROM music ORDER BY id DESC LIMIT 12");
$videoList = mysqli_query($conn, "SELECT thumbnail FROM videos ORDER BY id DESC LIMIT 12");
$albumList = mysqli_query($conn, "SELECT cover FROM albums ORDER BY id DESC LIMIT 12");

// 4. Fetch Logged-in Admin Info
$userEmail = $_SESSION['email'];
$userQuery = mysqli_query($conn, "SELECT * FROM admin_users WHERE email='$userEmail'");
$userData  = mysqli_fetch_assoc($userQuery);

$profileImg = getImagePath($userData['avatar'] ?? 'default.png');
$userName = !empty($userData['name']) ? $userData['name'] : 'Admin';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title> Music Sound Admin Dashboard</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.css" />
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --sidebar-bg: #0f111a;
            --accent-color: #e14eca;
            --secondary-accent: #357ffa;
            --body-bg: #f4f7fe;
            --glass-white: rgba(255, 255, 255, 0.8);
            --sidebar-width: 280px; /* Fixed variable for consistency */
        }

        /* Ensure 100% height and smooth rendering */
        html, body {
            height: 100%;
            margin: 0;
            padding: 0;
            -webkit-font-smoothing: antialiased;
        }

        body {
            font-family: 'Outfit', sans-serif;
            background: var(--body-bg);
            color: #2d3748;
            overflow-x: hidden;
        }

        /* Premium Loader */
        #pageLoader {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: #fff; display: flex; flex-direction: column; 
            justify-content: center; align-items: center; z-index: 99999;
        }
        .loader-ring {
            width: 80px; height: 80px; border: 5px solid #f3f3f3;
            border-top: 5px solid var(--accent-color); border-radius: 50%;
            animation: spin 1s cubic-bezier(0.68, -0.55, 0.27, 1.55) infinite;
        }
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }

        /* Sidebar Glassmorphism */
        .sidebar {
            position: fixed; 
            width: var(--sidebar-width); 
            height: 100vh;
            background: var(--sidebar-bg); 
            padding: 30px 20px; 
            transition: 0.5s cubic-bezier(0.4, 0, 0.2, 1); 
            z-index: 1000;
            box-shadow: 10px 0 30px rgba(0,0,0,0.1);
            overflow-y: auto; /* Allow scrolling if menu is long */
        }

        .sidebar h2 { 
            color: #fff; font-weight: 700; font-size: 26px; 
            margin-bottom: 40px; display: flex; align-items: center;
        }
        .sidebar h2 i { color: var(--accent-color); margin-right: 12px; }
        
        .sidebar a {
            padding: 14px 18px; display: flex; align-items: center;
            color: rgba(255, 255, 255, 0.5); text-decoration: none;
            border-radius: 15px; margin-bottom: 8px; transition: 0.3s all;
            font-weight: 400;
        }

        .sidebar a:hover, .sidebar a.active {
            background: linear-gradient(45deg, var(--accent-color), var(--secondary-accent));
            color: #fff; transform: translateX(8px);
            box-shadow: 0 10px 20px rgba(225, 78, 202, 0.3);
            font-weight: 600;
        }

        .sidebar a i { margin-right: 15px; width: 20px; font-size: 18px; }

        /* Top Navbar Blur */
        .top-navbar {
            position: fixed; 
            left: var(--sidebar-width); 
            right: 0; 
            height: 80px;
            background: var(--glass-white); 
            backdrop-filter: blur(15px);
            display: flex; 
            justify-content: space-between; 
            align-items: center;
            padding: 0 40px; 
            z-index: 999; 
            border-bottom: 1px solid rgba(0,0,0,0.05);
        }

        /* Main Content Scaling */
        .main-content { 
            margin-left: var(--sidebar-width); 
            padding: 120px 40px 40px; 
            min-height: 100vh;
            width: calc(100% - var(--sidebar-width));
        }

        /* Modern Cards */
        .card-stats {
            background: #fff; border: none; border-radius: 24px; padding: 30px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.03); 
            transition: 0.4s; position: relative; overflow: hidden;
            height: 100%; /* Ensures cards in a row match height */
        }

        .card-stats:hover { transform: translateY(-10px); box-shadow: 0 20px 40px rgba(0,0,0,0.08); }
        
        .card-stats h2 { font-size: 32px; font-weight: 800; color: #1e1e2f; margin-bottom: 0; }
        .card-stats p { letter-spacing: 1px; color: #8898aa !important; margin-bottom: 10px; }

        /* Swiper Design */
        .swiper { padding: 20px 0 60px; width: 100%; }
        .swiper-slide {
            border-radius: 22px; overflow: hidden;
            box-shadow: 0 15px 30px rgba(0,0,0,0.15); height: 280px;
            background: #000; border: 4px solid #fff; transition: 0.4s;
        }

        .swiper-slide img { width: 100%; height: 100%; object-fit: cover; transition: 0.6s; }
        .swiper-slide:hover img { transform: scale(1.15) rotate(2deg); opacity: 0.8; }

        .mobile-toggle { display: none; font-size: 24px; cursor: pointer; color: var(--sidebar-bg); }

        /* Full Width and Responsive Adjustments */
        @media (max-width: 992px) {
            .sidebar { left: calc(var(--sidebar-width) * -1); }
            .sidebar.active { left: 0; }
            .main-content { margin-left: 0; width: 100%; padding: 110px 20px 40px; }
            .top-navbar { left: 0; padding: 0 20px; }
            .mobile-toggle { display: block; }
        }
    </style>
</head>

<body>
    <div id="pageLoader">
        <div class="loader-ring"></div>
        <p class="mt-3 fw-bold text-muted text-uppercase" style="letter-spacing: 3px;">Harmonix Loading</p>
    </div>

    <div class="sidebar" id="sidebar">
        <h2><i class="fa-solid fa-compact-disc fa-spin"></i> Sound Music</h2>
        <nav>
            <a href="dashboard.php" class="active"><i class="fa-solid fa-grip"></i> Dashboard</a>
            <a href="profile.php"><i class="fa-regular fa-user-circle"></i> Profile</a>
            <a href="user.php"><i class="fa-solid fa-users-viewfinder"></i> Users</a>
            <a href="Music_View.php"><i class="fa-solid fa-music"></i> Musics </a>
            <a href="Video_View.php"><i class="fa-solid fa-play-cycle"></i> Videos </a>
            <a href="albums_View.php"><i class="fa-solid fa-record-vinyl"></i> Albums</a>
            <a href="settings.php"><i class="fa-solid fa-sliders"></i> Settings</a>
            <hr style="border-color: rgba(255,255,255,0.1); margin: 20px 0;">
            <a href="add_albums.php"><i class="fa-solid fa-folder-plus"></i> Add Album</a>
            <a href="add_music.php"><i class="fa-solid fa-cloud-arrow-up"></i> Add Music</a>
            <a href="add_video.php"><i class="fa-solid fa-file-video"></i> Add Video</a>
            <a href="admin_messages.php"><i class="fa-solid fa-envelope-open-text"></i> Messages</a>
            <a href="logout.php" class="text-danger mt-4"><i class="fa-solid fa-power-off"></i> Sign Out</a>
        </nav>
    </div>

    <div class="top-navbar">
        <div class="mobile-toggle" onclick="toggleSidebar()"><i class="fa-solid fa-bars-staggered"></i></div>
        <h4 class="mb-0 fw-bold d-none d-md-block" style="color: #1e1e2f;">System Overview</h4>
        <div class="dropdown">
            <div class="d-flex align-items-center" data-bs-toggle="dropdown" style="cursor: pointer;">
                <div class="text-end me-3 d-none d-md-block">
                    <p class="mb-0 fw-bold"><?php echo htmlspecialchars($userName); ?></p>
                    <span class="badge bg-soft-primary text-primary" style="font-size: 10px; background: rgba(53,127,250,0.1);">Verified Admin</span>
                </div>
                <img src="<?php echo $profileImg; ?>" class="rounded-circle border border-2 border-white shadow-sm" width="50" height="50" style="object-fit: cover;">
            </div>
            <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 p-2" style="border-radius: 15px;">
                <li><a class="dropdown-item rounded-3" href="profile.php"><i class="fa-regular fa-user me-2"></i> Account</a></li>
                <li><a class="dropdown-item rounded-3" href="settings.php"><i class="fa-solid fa-gear me-2"></i> Preferences</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item rounded-3 text-danger" href="logout.php"><i class="fa-solid fa-arrow-right-from-bracket me-2"></i> Logout</a></li>
            </ul>
        </div>
    </div>

    <div class="main-content">
        <div class="container-fluid"> <div class="row mb-4">
                <div class="col-12 gs-anim">
                    <h1 class="fw-bold" style="font-size: 2.5rem; color: #1e1e2f;">Performance Data</h1>
                    <p class="text-muted">Real-time statistics of your music platform content.</p>
                </div>
            </div>

            <div class="row g-4 mb-5">
                <div class="col-xl-3 col-md-6 gs-anim">
                    <div class="card-stats">
                        <p class="text-uppercase small fw-bold">Total Musics</p>
                        <h2 class="counter"><?php echo $musicCount; ?></h2>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6 gs-anim">
                    <div class="card-stats">
                        <p class="text-uppercase small fw-bold">Total Videos</p>
                        <h2 class="counter"><?php echo $videoCount; ?></h2>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6 gs-anim">
                    <div class="card-stats">
                        <p class="text-uppercase small fw-bold">Total Albums</p>
                        <h2 class="counter"><?php echo $albumCount; ?></h2>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6 gs-anim">
                    <div class="card-stats">
                        <p class="text-uppercase small fw-bold">Active Users</p>
                        <h2 class="counter"><?php echo $userCount; ?></h2>
                    </div>
                </div>
            </div>

            <h3 class="fw-bold mb-4 gs-anim"><i class="fa fa-bolt me-2 text-warning"></i> Recent Music Releases</h3>
            <div class="swiper mySwiper gs-anim">
                <div class="swiper-wrapper">
                    <?php while($row = mysqli_fetch_assoc($musicList)) { ?>
                        <div class="swiper-slide">
                            <img src="<?php echo getImagePath($row['cover_image'], 'music_covers'); ?>" alt="Music">
                        </div>
                    <?php } ?>
                </div>
                <div class="swiper-pagination"></div>
            </div>

            <h3 class="fw-bold mb-4 gs-anim"><i class="fa fa-fire me-2 text-danger"></i> Latest Video Premieres</h3>
            <div class="swiper mySwiper gs-anim">
                <div class="swiper-wrapper">
                    <?php while($row = mysqli_fetch_assoc($videoList)) { ?>
                        <div class="swiper-slide">
                            <img src="<?php echo getImagePath($row['thumbnail'], 'video_thumbnails'); ?>" alt="Video">
                        </div>
                    <?php } ?>
                </div>
                <div class="swiper-pagination"></div>
            </div>

            <h3 class="fw-bold mb-4 gs-anim"><i class="fa fa-layer-group me-2 text-success"></i> New Album Entries</h3>
            <div class="swiper mySwiper gs-anim">
                <div class="swiper-wrapper">
                    <?php while($row = mysqli_fetch_assoc($albumList)) { ?>
                        <div class="swiper-slide">
                            <img src="<?php echo getImagePath($row['cover'], 'albums'); ?>" alt="Album">
                        </div>
                    <?php } ?>
                </div>
                <div class="swiper-pagination"></div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js"></script>

    <script>
        // Page Loader with GSAP
        window.addEventListener('load', () => {
            gsap.to("#pageLoader", {
                opacity: 0, 
                duration: 0.8, 
                onComplete: () => {
                    document.getElementById('pageLoader').style.display = 'none';
                    gsap.from(".gs-anim", {
                        y: 30,
                        opacity: 0,
                        duration: 0.8,
                        stagger: 0.15,
                        ease: "power3.out"
                    });
                }
            });
        });

        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('active');
        }

        // Animated Counter
        document.querySelectorAll('.counter').forEach(counter => {
            const target = +counter.innerText;
            let count = 0;
            const updateCount = () => {
                const inc = target / 60; // Faster update for 100% feel
                if (count < target) {
                    count += inc;
                    counter.innerText = Math.ceil(count);
                    setTimeout(updateCount, 15);
                } else {
                    counter.innerText = target;
                }
            };
            updateCount();
        });

        // Initialize Swiper
        new Swiper(".mySwiper", {
            slidesPerView: 1.2,
            spaceBetween: 20,
            autoplay: { delay: 4000, disableOnInteraction: false },
            pagination: { el: ".swiper-pagination", clickable: true },
            breakpoints: {
                576: { slidesPerView: 2.2 },
                768: { slidesPerView: 3.2 },
                1200: { slidesPerView: 4.5 },
                1600: { slidesPerView: 5.5 }
            }
        });
    </script>
</body>
</html>