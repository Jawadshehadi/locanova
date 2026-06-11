<?php
// qr_view.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Try to include init.php first if it exists
if (file_exists(__DIR__ . '/init.php')) {
    require_once __DIR__ . '/init.php';
} else {
    require_once __DIR__ . '/db_connect.php';
}

// Check if h() function exists, if not define it
if (!function_exists('h')) {
    function h($str) { return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8'); }
}

$provider_id = (int)($_GET['id'] ?? 0);
if ($provider_id <= 0) {
    die('<!DOCTYPE html><html><body><h1>Invalid provider ID</h1></body></html>');
}

// Fetch provider details
$stmt = $conn->prepare("
    SELECT id, name, email, phone, address, profile_image, description, website 
    FROM business_owner 
    WHERE id = ?
");
$stmt->bind_param('i', $provider_id);
$stmt->execute();
$provider = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$provider) {
    die('Provider not found');
}

// Fetch services
$stmt = $conn->prepare("
    SELECT id, name, category, price, profile_image, description 
    FROM services 
    WHERE owner_id = ? 
    ORDER BY created_at DESC 
    LIMIT 6
");
$stmt->bind_param('i', $provider_id);
$stmt->execute();
$services = $stmt->get_result();
$stmt->close();

// Fetch stats
$services_count = $conn->query("SELECT COUNT(*) c FROM services WHERE owner_id=$provider_id")->fetch_assoc()['c'] ?? 0;
$deals_count = $conn->query("SELECT COUNT(*) c FROM deals WHERE owner_id=$provider_id")->fetch_assoc()['c'] ?? 0;
$reviews_result = $conn->query("
    SELECT COUNT(*) c, AVG(rating) avg_rating 
    FROM reviews r 
    JOIN services s ON r.service_id = s.id 
    WHERE s.owner_id = $provider_id
");
$reviews_data = $reviews_result->fetch_assoc();
$reviews_count = $reviews_data['c'] ?? 0;
$avg_rating = $reviews_data['avg_rating'] ? round($reviews_data['avg_rating'], 1) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?=h($provider['name'])?> - Business Card</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #4F46E5;
            --secondary: #10B981;
            --warning: #F59E0B;
        }
        
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        }
        
        .business-card {
            max-width: 600px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
            animation: slideUp 0.5s ease-out;
        }
        
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .card-header-custom {
            background: linear-gradient(135deg, var(--primary) 0%, #6366f1 100%);
            padding: 40px 30px;
            text-align: center;
            position: relative;
        }
        
        .profile-image {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            border: 5px solid white;
            object-fit: cover;
            margin: 0 auto 20px;
            display: block;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        
        .profile-placeholder {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            border: 5px solid white;
            background: rgba(255,255,255,0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        
        .business-name {
            color: white;
            font-size: 28px;
            font-weight: 700;
            margin: 0 0 10px 0;
        }
        
        .business-email {
            color: rgba(255,255,255,0.9);
            font-size: 16px;
            margin: 0;
        }
        
        .card-body-custom {
            padding: 30px;
        }
        
        .stats-row {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin-bottom: 30px;
        }
        
        .stat-box {
            text-align: center;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 12px;
            transition: transform 0.2s;
        }
        
        .stat-box:hover {
            transform: translateY(-5px);
        }
        
        .stat-number {
            font-size: 28px;
            font-weight: 700;
            color: var(--primary);
            margin: 0;
        }
        
        .stat-label {
            font-size: 13px;
            color: #6c757d;
            margin: 5px 0 0 0;
        }
        
        .info-item {
            display: flex;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid #e9ecef;
        }
        
        .info-item:last-child {
            border-bottom: none;
        }
        
        .info-icon {
            width: 40px;
            height: 40px;
            background: rgba(79, 70, 229, 0.1);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary);
            margin-right: 15px;
        }
        
        .info-content {
            flex: 1;
        }
        
        .info-label {
            font-size: 12px;
            color: #6c757d;
            margin: 0 0 3px 0;
        }
        
        .info-value {
            font-size: 15px;
            color: #212529;
            margin: 0;
            font-weight: 500;
        }
        
        .section-title {
            font-size: 18px;
            font-weight: 700;
            margin: 30px 0 20px 0;
            color: #212529;
            display: flex;
            align-items: center;
        }
        
        .section-title i {
            margin-right: 10px;
            color: var(--primary);
        }
        
        .service-card {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 15px;
            margin-bottom: 15px;
            transition: all 0.2s;
        }
        
        .service-card:hover {
            background: #e9ecef;
            transform: translateX(5px);
        }
        
        .service-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
        
        .service-name {
            font-weight: 600;
            color: #212529;
            margin: 0;
        }
        
        .service-price {
            color: var(--secondary);
            font-weight: 700;
            font-size: 18px;
        }
        
        .service-category {
            display: inline-block;
            background: var(--primary);
            color: white;
            padding: 4px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .action-buttons {
            display: flex;
            gap: 10px;
            margin-top: 30px;
        }
        
        .btn-action {
            flex: 1;
            padding: 15px;
            border-radius: 12px;
            font-weight: 600;
            border: none;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        
        .btn-primary-custom {
            background: var(--primary);
            color: white;
        }
        
        .btn-primary-custom:hover {
            background: #4338ca;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(79, 70, 229, 0.3);
        }
        
        .btn-success-custom {
            background: var(--secondary);
            color: white;
        }
        
        .btn-success-custom:hover {
            background: #059669;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(16, 185, 129, 0.3);
        }
        
        .rating-display {
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .rating-stars {
            color: #F59E0B;
        }
        
        .rating-number {
            font-weight: 700;
            color: #212529;
        }
        
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #6c757d;
        }
        
        .empty-state i {
            font-size: 48px;
            margin-bottom: 15px;
            opacity: 0.3;
        }
    </style>
</head>
<body>
    <div class="business-card">
        <!-- Header with Profile -->
        <div class="card-header-custom">
            <?php $img = 'uploads/owners/'.($provider['profile_image']??''); ?>
            <?php if(!empty($provider['profile_image']) && file_exists(__DIR__.'/'.$img)): ?>
                <img src="<?=$img?>" class="profile-image" alt="<?=h($provider['name'])?>">
            <?php else: ?>
                <div class="profile-placeholder">
                    <i class="fas fa-building fa-3x text-white"></i>
                </div>
            <?php endif; ?>
            
            <h1 class="business-name"><?=h($provider['name'])?></h1>
            <p class="business-email">
                <i class="fas fa-envelope me-2"></i><?=h($provider['email'])?>
            </p>
        </div>
        
        <!-- Body Content -->
        <div class="card-body-custom">
            <!-- Stats Row -->
            <div class="stats-row">
                <div class="stat-box">
                    <div class="stat-number"><?=$services_count?></div>
                    <div class="stat-label">Services</div>
                </div>
                <div class="stat-box">
                    <div class="stat-number"><?=$deals_count?></div>
                    <div class="stat-label">Active Deals</div>
                </div>
                <div class="stat-box">
                    <?php if($reviews_count > 0): ?>
                        <div class="rating-display" style="justify-content: center;">
                            <span class="rating-stars">★</span>
                            <span class="rating-number"><?=$avg_rating?></span>
                        </div>
                        <div class="stat-label"><?=$reviews_count?> Reviews</div>
                    <?php else: ?>
                        <div class="stat-number">-</div>
                        <div class="stat-label">No Reviews</div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Contact Information -->
            <?php if(!empty($provider['phone']) || !empty($provider['address']) || !empty($provider['website'])): ?>
                <div class="section-title">
                    <i class="fas fa-info-circle"></i>
                    Contact Information
                </div>
                
                <?php if(!empty($provider['phone'])): ?>
                <div class="info-item">
                    <div class="info-icon">
                        <i class="fas fa-phone"></i>
                    </div>
                    <div class="info-content">
                        <div class="info-label">Phone</div>
                        <div class="info-value"><?=h($provider['phone'])?></div>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if(!empty($provider['address'])): ?>
                <div class="info-item">
                    <div class="info-icon">
                        <i class="fas fa-map-marker-alt"></i>
                    </div>
                    <div class="info-content">
                        <div class="info-label">Address</div>
                        <div class="info-value"><?=h($provider['address'])?></div>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if(!empty($provider['website'])): ?>
                <div class="info-item">
                    <div class="info-icon">
                        <i class="fas fa-globe"></i>
                    </div>
                    <div class="info-content">
                        <div class="info-label">Website</div>
                        <div class="info-value">
                            <a href="<?=h($provider['website'])?>" target="_blank" style="color: var(--primary); text-decoration: none;">
                                <?=h($provider['website'])?>
                            </a>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            <?php endif; ?>
            
            <?php if(!empty($provider['description'])): ?>
                <div class="section-title">
                    <i class="fas fa-align-left"></i>
                    About Us
                </div>
                <p style="color: #6c757d; line-height: 1.6;"><?=h($provider['description'])?></p>
            <?php endif; ?>
            
            <!-- Services -->
            <div class="section-title">
                <i class="fas fa-briefcase"></i>
                Our Services
            </div>
            
            <?php if($services->num_rows > 0): ?>
                <?php while($service = $services->fetch_assoc()): ?>
                    <div class="service-card">
                        <div class="service-header">
                            <div>
                                <h3 class="service-name"><?=h($service['name'])?></h3>
                                <span class="service-category"><?=h($service['category'])?></span>
                            </div>
                            <div class="service-price">$<?=number_format($service['price'], 2)?></div>
                        </div>
                        <?php if(!empty($service['description'])): ?>
                            <p style="margin: 0; color: #6c757d; font-size: 14px;">
                                <?=h(substr($service['description'], 0, 100)) . (strlen($service['description']) > 100 ? '...' : '')?>
                            </p>
                        <?php endif; ?>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-briefcase"></i>
                    <p>No services available yet</p>
                </div>
            <?php endif; ?>
            
            <!-- Action Buttons -->
            <div class="action-buttons">
                <?php if(!empty($provider['phone'])): ?>
                    <a href="tel:<?=h($provider['phone'])?>" class="btn-action btn-primary-custom">
                        <i class="fas fa-phone"></i>
                        Call Now
                    </a>
                <?php endif; ?>
                <?php if(!empty($provider['email'])): ?>
                    <a href="mailto:<?=h($provider['email'])?>" class="btn-action btn-success-custom">
                        <i class="fas fa-envelope"></i>
                        Email Us
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>