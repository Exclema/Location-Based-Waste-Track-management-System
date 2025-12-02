<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('index.php');
}

if (isAdmin()) {
    redirect('admin_dashboard.php');
}

// Get consumer location
$user_id = $_SESSION['user_id'];
$user_sql = "SELECT * FROM users WHERE id = $user_id";
$user_result = $conn->query($user_sql);
$user = $user_result->fetch_assoc();

$user_lat = $user['location_lat'] ?? -1.1500;
$user_lng = $user['location_lng'] ?? 36.9667;
$location_name = $user['location_name'] ?? 'Ruiru';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consumer Dashboard - Ruiru Waste Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body { background-color: #f8f9fa; }
        .navbar { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        #map { height: 500px; border-radius: 10px; box-shadow: 0 0 20px rgba(0,0,0,0.1); }
        .info-card { transition: transform 0.2s; }
        .info-card:hover { transform: translateY(-5px); box-shadow: 0 5px 20px rgba(0,0,0,0.1); }
    </style>
</head>
<body>
    <!-- Enhanced Navigation Bar -->
    <nav class="navbar navbar-dark">
        <div class="container-fluid">
            <span class="navbar-brand mb-0 h1">
                <i class="bi bi-speedometer2"></i> Consumer Dashboard
            </span>
            <div class="d-flex align-items-center text-white">
                <a href="consumer_complaints.php" class="btn btn-outline-light btn-sm me-2">
                    <i class="bi bi-chat-square-text"></i> Complaints
                </a>
                <a href="consumer_subscription.php" class="btn btn-outline-light btn-sm me-2">
                    <i class="bi bi-credit-card"></i> Subscription
                </a>
                <span class="me-3">
                    <i class="bi bi-person-circle"></i> <?php echo $_SESSION['full_name']; ?>
                </span>
                <a href="logout.php" class="btn btn-outline-light btn-sm">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container py-4">
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <h4><i class="bi bi-house-heart"></i> Welcome, <?php echo $_SESSION['full_name']; ?>!</h4>
                        <p class="text-muted mb-0">Track waste collection in your area: <strong><?php echo $location_name; ?></strong></p>
                        <small class="text-info"><i class="bi bi-info-circle"></i> You'll only see bins and trucks within 5km of your location</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-8 mb-4">
                <div class="card info-card">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="bi bi-geo-alt"></i> Nearby Waste Collection Activity</h5>
                    </div>
                    <div class="card-body p-0">
                        <div id="map"></div>
                    </div>
                </div>

                <div class="card mt-4">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="bi bi-info-circle"></i> How It Works</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4 text-center mb-3">
                                <i class="bi bi-trash fs-1 text-success"></i>
                                <h6 class="mt-2">Track Bins</h6>
                                <p class="small text-muted">View bins near you with real-time fill levels</p>
                            </div>
                            <div class="col-md-4 text-center mb-3">
                                <i class="bi bi-truck fs-1 text-primary"></i>
                                <h6 class="mt-2">Live Tracking</h6>
                                <p class="small text-muted">See trucks assigned to collect near you</p>
                            </div>
                            <div class="col-md-4 text-center mb-3">
                                <i class="bi bi-bell fs-1 text-warning"></i>
                                <h6 class="mt-2">Get Notified</h6>
                                <p class="small text-muted">Know when bins near you will be emptied</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card info-card mb-3">
                    <div class="card-header bg-primary text-white">
                        <h6 class="mb-0"><i class="bi bi-truck"></i> Active Trucks</h6>
                    </div>
                    <div class="card-body" style="max-height: 250px; overflow-y: auto;">
                        <div id="trucksList">
                            <div class="text-center py-3">
                                <div class="spinner-border text-primary" role="status"></div>
                                <p class="mt-2 text-muted">Loading trucks...</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card info-card">
                    <div class="card-header bg-info text-white">
                        <h6 class="mb-0"><i class="bi bi-lightbulb"></i> Quick Tips</h6>
                    </div>
                    <div class="card-body">
                        <ul class="small mb-0">
                            <li>🟢 Green bins: Less than 50% full</li>
                            <li>🟡 Yellow bins: 50-74% full</li>
                            <li>🔴 Red bins: 75%+ (collection scheduled)</li>
                            <li>Only bins within 5km radius are shown</li>
                            <li>Trucks appear when collecting near you</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const USER_LAT = <?php echo $user_lat; ?>;
        const USER_LNG = <?php echo $user_lng; ?>;
        const MAX_DISTANCE_KM = 5; // Show only within 5km

        // Calculate distance between two points using Haversine formula
        function calculateDistance(lat1, lon1, lat2, lon2) {
            const R = 6371; // Earth's radius in km
            const dLat = (lat2 - lat1) * Math.PI / 180;
            const dLon = (lon2 - lon1) * Math.PI / 180;
            const a = Math.sin(dLat/2) * Math.sin(dLat/2) +
                    Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
                    Math.sin(dLon/2) * Math.sin(dLon/2);
            const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
            return R * c;
        }

        function loadBins() {
            fetch('api_bins.php')
                .then(response => response.json())
                .then(data => {
                    // Filter bins within 5km
                    const nearbyBins = data.filter(bin => {
                        const distance = calculateDistance(
                            USER_LAT, USER_LNG,
                            parseFloat(bin.location_lat),
                            parseFloat(bin.location_lng)
                        );
                        return distance <= MAX_DISTANCE_KM;
                    });

                    if (nearbyBins.length === 0) {
                        document.getElementById('binsList').innerHTML = 
                            '<p class="text-center text-muted">No bins within 5km of your location</p>';
                        return;
                    }

                    let binsHTML = '';
                    nearbyBins.forEach(bin => {
                        const fillLevel = parseInt(bin.fill_level);
                        const distance = calculateDistance(
                            USER_LAT, USER_LNG,
                            parseFloat(bin.location_lat),
                            parseFloat(bin.location_lng)
                        );
                        const alertBadge = fillLevel >= 75 ? 
                            '<span class="badge bg-danger">Collection Soon</span>' : 
                            fillLevel >= 50 ? '<span class="badge bg-warning">Filling Up</span>' : 
                            '<span class="badge bg-success">Available</span>';

                        binsHTML += `
                            <div class="card mb-2">
                                <div class="card-body p-2">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <strong class="small">${bin.bin_name}</strong>
                                        ${alertBadge}
                                    </div>
                                    <div class="progress" style="height: 12px;">
                                        <div class="progress-bar bg-${fillLevel >= 75 ? 'danger' : fillLevel >= 50 ? 'warning' : 'success'}" 
                                             style="width: ${fillLevel}%"></div>
                                    </div>
                                    <small class="text-muted">${fillLevel}% full • ${distance.toFixed(1)}km away</small>
                                </div>
                            </div>
                        `;
                    });

                    document.getElementById('binsList').innerHTML = binsHTML;
                });
        }

        function loadTrucks() {
            fetch('api_trucks.php')
                .then(response => response.json())
                .then(data => {
                    // Filter trucks within 5km
                    const nearbyTrucks = data.filter(truck => {
                        const distance = calculateDistance(
                            USER_LAT, USER_LNG,
                            parseFloat(truck.current_lat),
                            parseFloat(truck.current_lng)
                        );
                        return distance <= MAX_DISTANCE_KM;
                    });

                    if (nearbyTrucks.length === 0) {
                        document.getElementById('trucksList').innerHTML = 
                            '<p class="text-center text-muted">No trucks active near you</p>';
                        return;
                    }

                    let trucksHTML = '';
                    nearbyTrucks.forEach(truck => {
                        const distance = calculateDistance(
                            USER_LAT, USER_LNG,
                            parseFloat(truck.current_lat),
                            parseFloat(truck.current_lng)
                        );
                        const statusBadge = truck.status === 'en_route' ? 'primary' : 
                                          truck.status === 'collecting' ? 'warning' : 'secondary';
                        const statusText = truck.status === 'en_route' ? 'Coming to Your Area' : 
                                         truck.status === 'collecting' ? 'Collecting Nearby' : 'Idle';

                        trucksHTML += `
                            <div class="card mb-2">
                                <div class="card-body p-2">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <strong class="small">${truck.truck_name}</strong>
                                        <span class="badge bg-${statusBadge}">${statusText}</span>
                                    </div>
                                    <small class="text-muted"><i class="bi bi-geo-alt"></i> ${distance.toFixed(1)}km from you</small>
                                </div>
                            </div>
                        `;
                    });

                    document.getElementById('trucksList').innerHTML = trucksHTML;
                });
        }

        // Map initialization
        const script = document.createElement('script');
        script.src = `https://maps.googleapis.com/maps/api/js?key=AIzaSyDvDfsBXrkkdtgoIPhhfmIQNJRd8jU8BL8&callback=initMap`;
        script.async = true;
        document.head.appendChild(script);

        let map, markers = [];

        function initMap() {
            map = new google.maps.Map(document.getElementById('map'), {
                center: { lat: -1.1500, lng: 36.9667 }, // Ruiru center
                zoom: 13
            });
            
            updateMap();
            setInterval(updateMap, 5000);
        }

        function updateMap() {
            // Clear old markers
            markers.forEach(m => m.setMap(null));
            markers = [];
            
            // Load bins
            fetch('api_bins.php')
                .then(r => r.json())
                .then(bins => {
                    bins.forEach(bin => {
                        const color = bin.fill_level >= 75 ? '#f44336' : 
                                     bin.fill_level >= 50 ? '#ff9800' : '#4caf50';
                        
                        const marker = new google.maps.Marker({
                            position: { lat: parseFloat(bin.location_lat), lng: parseFloat(bin.location_lng) },
                            map: map,
                            icon: {
                                path: google.maps.SymbolPath.CIRCLE,
                                scale: 10,
                                fillColor: color,
                                fillOpacity: 1,
                                strokeColor: '#fff',
                                strokeWeight: 2
                            },
                            title: bin.bin_name
                        });
                        markers.push(marker);
                    });
                });
            
            // Load trucks
            fetch('api_trucks.php')
                .then(r => r.json())
                .then(trucks => {
                    trucks.forEach(truck => {
                        const marker = new google.maps.Marker({
                            position: { lat: parseFloat(truck.current_lat), lng: parseFloat(truck.current_lng) },
                            map: map,
                            icon: 'https://maps.google.com/mapfiles/ms/icons/blue-dot.png',
                            title: truck.truck_name
                        });
                        markers.push(marker);
                    });
                });
        }

        // Initial load
        loadBins();
        loadTrucks();

        // Update every 5 seconds
        setInterval(() => {
            loadBins();
            loadTrucks();
        }, 5000);
    </script>
</body>
</html>