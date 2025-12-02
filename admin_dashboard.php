<?php
require_once 'config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('index.php');
}

$total_bins = $conn->query("SELECT COUNT(*) as count FROM trash_bins")->fetch_assoc()['count'];
$total_trucks = $conn->query("SELECT COUNT(*) as count FROM waste_trucks")->fetch_assoc()['count'];
$bins_needing_service = $conn->query("SELECT COUNT(*) as count FROM trash_bins WHERE fill_level >= 75")->fetch_assoc()['count'];

// Get pending complaints count
$pending_complaints = $conn->query("SELECT COUNT(*) as count FROM complaints WHERE status = 'pending'")->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Waste Management Ruiru</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body { background-color: #f8f9fa; }
        .navbar { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .stat-card { border-left: 4px solid; transition: transform 0.2s; }
        .stat-card:hover { transform: translateY(-5px); box-shadow: 0 5px 20px rgba(0,0,0,0.1); }
        #map { height: 600px; border-radius: 10px; box-shadow: 0 0 20px rgba(0,0,0,0.1); }
        .bin-card { cursor: pointer; transition: all 0.2s; }
        .bin-card:hover { transform: scale(1.02); box-shadow: 0 4px 12px rgba(0,0,0,0.15); }
        .truck-btn { width: 100%; margin-bottom: 5px; }
    </style>
</head>
<body>
    <!-- Enhanced Navigation Bar with Complaints Button -->
    <nav class="navbar navbar-dark">
        <div class="container-fluid">
            <span class="navbar-brand mb-0 h1">
                <i class="bi bi-trash3"></i> Waste Management - Ruiru, Kenya (Admin)
            </span>
            <div class="d-flex align-items-center text-white">
                <a href="admin_complaints.php" class="btn btn-outline-light btn-sm me-2">
                    <i class="bi bi-chat-square-dots"></i> Complaints
                    <?php if ($pending_complaints > 0): ?>
                    <span class="badge bg-danger"><?php echo $pending_complaints; ?></span>
                    <?php endif; ?>
                </a>
                <span class="me-3"><i class="bi bi-person-circle"></i> <?php echo $_SESSION['full_name']; ?></span>
                <a href="logout.php" class="btn btn-outline-light btn-sm"><i class="bi bi-box-arrow-right"></i> Logout</a>
            </div>
        </div>
    </nav>

    <div class="container-fluid py-4">
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card stat-card border-success">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-1">Total Trash Bins</h6>
                                <h2 class="mb-0"><?php echo $total_bins; ?></h2>
                            </div>
                            <div class="text-success"><i class="bi bi-trash fs-1"></i></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stat-card border-primary">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-1">Active Trucks</h6>
                                <h2 class="mb-0"><?php echo $total_trucks; ?></h2>
                            </div>
                            <div class="text-primary"><i class="bi bi-truck fs-1"></i></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stat-card border-warning">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-1">Bins Needing Service</h6>
                                <h2 class="mb-0"><?php echo $bins_needing_service; ?></h2>
                            </div>
                            <div class="text-warning"><i class="bi bi-exclamation-triangle fs-1"></i></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-8 mb-4">
                <div class="card">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-map"></i> Live Tracking Map - Ruiru Town</h5>
                        <span class="badge bg-success">Auto-updating</span>
                    </div>
                    <div class="card-body p-0">
                        <div id="map"></div>
                    </div>
                </div>

                <!-- Truck Assignment Section -->
                <div class="card mt-3">
                    <div class="card-header bg-primary text-white">
                        <h6 class="mb-0"><i class="bi bi-truck"></i> Manual Truck Assignment</h6>
                    </div>
                    <div class="card-body">
                        <p class="text-muted small">Click on a full bin below, then assign an available truck to collect it.</p>
                        <div id="assignmentSection"></div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card mb-3">
                    <div class="card-header bg-success text-white">
                        <h6 class="mb-0"><i class="bi bi-trash"></i> Trash Bins Status</h6>
                    </div>
                    <div class="card-body" style="max-height: 400px; overflow-y: auto;">
                        <div id="binsList">
                            <div class="text-center py-3">
                                <div class="spinner-border text-success" role="status"></div>
                                <p class="mt-2 text-muted">Loading bins...</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h6 class="mb-0"><i class="bi bi-truck"></i> Waste Trucks</h6>
                    </div>
                    <div class="card-body" style="max-height: 300px; overflow-y: auto;">
                        <div id="trucksList">
                            <div class="text-center py-3">
                                <div class="spinner-border text-primary" role="status"></div>
                                <p class="mt-2 text-muted">Loading trucks...</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Assignment Modal -->
    <div class="modal fade" id="assignModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="bi bi-truck"></i> Assign Truck to Bin</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Assign a truck to collect: <strong id="selectedBinName"></strong></p>
                    <p class="text-muted small">Fill Level: <span id="selectedBinLevel"></span></p>
                    <hr>
                    <h6>Select Available Truck:</h6>
                    <div id="availableTrucks"></div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // REPLACE WITH YOUR ACTUAL GOOGLE MAPS API KEY
        const GOOGLE_MAPS_API_KEY = 'AIzaSyDvDfsBXrkkdtgoIPhhfmIQNJRd8jU8BL8';
        
        let selectedBinId = null;
        const assignModal = new bootstrap.Modal(document.getElementById('assignModal'));
        
        let map;
        let binMarkers = [];
        let truckMarkers = [];
        let truckPaths = [];
        let previousTruckPositions = {};

        // Custom truck icon
        const truckIcon = {
            path: 'M12 2C11.4477 2 11 2.44772 11 3V4H5C3.34315 4 2 5.34315 2 7V14C2 15.6569 3.34315 17 5 17H6.17071C6.58254 18.1652 7.69378 19 9 19C10.3062 19 11.4175 18.1652 11.8293 17H14.1707C14.5825 18.1652 15.6938 19 17 19C18.3062 19 19.4175 18.1652 19.8293 17H20C21.1046 17 22 16.1046 22 15V11C22 10.7348 21.8946 10.4804 21.7071 10.2929L19.7071 8.29289C19.5196 8.10536 19.2652 8 19 8H17V3C17 2.44772 16.5523 2 16 2H12ZM15 6V8H11V6H15Z',
            fillColor: '#007bff',
            fillOpacity: 1,
            strokeColor: '#ffffff',
            strokeWeight: 2,
            scale: 1.2,
            anchor: {x: 12, y: 12},
            rotation: 0
        };

        // Load Google Maps API
        const script = document.createElement('script');
        script.src = `https://maps.googleapis.com/maps/api/js?key=${GOOGLE_MAPS_API_KEY}&callback=initMap`;
        script.async = true;
        script.defer = true;
        document.head.appendChild(script);

        function initMap() {
            map = new google.maps.Map(document.getElementById('map'), {
                center: { lat: -1.1500, lng: 36.9667 }, // Ruiru center
                zoom: 14,
                styles: [
                    {
                        featureType: "poi",
                        elementType: "labels",
                        stylers: [{ visibility: "off" }]
                    }
                ]
            });

            loadBins();
            loadTrucks();
            
            // Update every 3 seconds for smoother animation
            setInterval(() => {
                loadBins();
                updateTruckPositions();
                fetch('simulate_truck_movement.php');
            }, 3000);
        }

        function calculateBearing(lat1, lng1, lat2, lng2) {
            const dLng = (lng2 - lng1) * Math.PI / 180;
            const lat1Rad = lat1 * Math.PI / 180;
            const lat2Rad = lat2 * Math.PI / 180;
            
            const y = Math.sin(dLng) * Math.cos(lat2Rad);
            const x = Math.cos(lat1Rad) * Math.sin(lat2Rad) -
                      Math.sin(lat1Rad) * Math.cos(lat2Rad) * Math.cos(dLng);
            
            let bearing = Math.atan2(y, x) * 180 / Math.PI;
            bearing = (bearing + 360) % 360;
            return bearing;
        }

        function animateTruck(marker, oldPos, newPos, duration) {
            const start = Date.now();
            const bearing = calculateBearing(oldPos.lat, oldPos.lng, newPos.lat, newPos.lng);
            
            function frame() {
                const now = Date.now();
                const progress = Math.min((now - start) / duration, 1);
                
                // Smooth interpolation
                const lat = oldPos.lat + (newPos.lat - oldPos.lat) * progress;
                const lng = oldPos.lng + (newPos.lng - oldPos.lng) * progress;
                
                marker.setPosition({ lat, lng });
                
                // Rotate icon to face direction of travel
                const icon = marker.getIcon();
                icon.rotation = bearing;
                marker.setIcon(icon);
                
                if (progress < 1) {
                    requestAnimationFrame(frame);
                }
            }
            
            requestAnimationFrame(frame);
        }

        function loadBins() {
            fetch('api_bins.php')
                .then(response => response.json())
                .then(data => {
                    // Clear existing bin markers
                    binMarkers.forEach(marker => marker.setMap(null));
                    binMarkers = [];

                    let binsHTML = '';
                    
                    data.forEach(bin => {
                        const fillLevel = parseInt(bin.fill_level);
                        const fillColor = fillLevel >= 75 ? '#dc3545' : fillLevel >= 50 ? '#ffc107' : '#28a745';
                        const colorClass = fillLevel >= 75 ? 'danger' : fillLevel >= 50 ? 'warning' : 'success';
                        const needsService = fillLevel >= 75;
                        
                        // Create bin marker
                        const marker = new google.maps.Marker({
                            position: { lat: parseFloat(bin.location_lat), lng: parseFloat(bin.location_lng) },
                            map: map,
                            icon: {
                                path: google.maps.SymbolPath.CIRCLE,
                                scale: 10,
                                fillColor: fillColor,
                                fillOpacity: 1,
                                strokeColor: '#ffffff',
                                strokeWeight: 2
                            },
                            title: bin.bin_name
                        });

                        const infoWindow = new google.maps.InfoWindow({
                            content: `
                                <div style="padding: 10px;">
                                    <h6><strong>${bin.bin_name}</strong></h6>
                                    <p class="mb-1"><strong>Fill Level:</strong> ${fillLevel}%</p>
                                    <div class="progress" style="height: 20px;">
                                        <div class="progress-bar bg-${colorClass}" 
                                             style="width: ${fillLevel}%">${fillLevel}%</div>
                                    </div>
                                </div>
                            `
                        });

                        marker.addListener('click', () => {
                            infoWindow.open(map, marker);
                        });

                        binMarkers.push(marker);

                        binsHTML += `
                            <div class="mb-2 p-2 border-start border-${colorClass} border-3 bin-card" 
                                 onclick="${needsService ? `showAssignModal(${bin.id}, '${bin.bin_name}', ${fillLevel})` : ''}"
                                 style="${needsService ? 'cursor:pointer;' : ''}">
                                <div class="d-flex justify-content-between align-items-center">
                                    <strong>${bin.bin_name}</strong>
                                    ${needsService ? '<span class="badge bg-danger">Assign Truck</span>' : ''}
                                </div>
                                <div class="progress mt-1" style="height: 15px;">
                                    <div class="progress-bar bg-${colorClass}" 
                                         style="width: ${fillLevel}%">${fillLevel}%</div>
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
                    let trucksHTML = '';
                    
                    data.forEach((truck, index) => {
                        const currentPos = {
                            lat: parseFloat(truck.current_lat),
                            lng: parseFloat(truck.current_lng)
                        };
                        
                        // Find existing marker or create new one
                        let marker = truckMarkers.find(m => m.truckId === truck.id);
                        
                        if (!marker) {
                            // Create new marker
                            marker = new google.maps.Marker({
                                position: currentPos,
                                map: map,
                                icon: Object.assign({}, truckIcon),
                                title: truck.truck_name,
                                truckId: truck.id
                            });
                            truckMarkers.push(marker);
                            previousTruckPositions[truck.id] = currentPos;
                        } else {
                            // Animate to new position
                            const oldPos = previousTruckPositions[truck.id];
                            if (oldPos.lat !== currentPos.lat || oldPos.lng !== currentPos.lng) {
                                animateTruck(marker, oldPos, currentPos, 3000);
                                previousTruckPositions[truck.id] = currentPos;
                            }
                        }

                        // Draw path if en_route
                        if (truck.status === 'en_route' && truck.destination_lat && truck.destination_lng) {
                            const path = new google.maps.Polyline({
                                path: [
                                    currentPos,
                                    { lat: parseFloat(truck.destination_lat), lng: parseFloat(truck.destination_lng) }
                                ],
                                geodesic: true,
                                strokeColor: '#007bff',
                                strokeOpacity: 0.5,
                                strokeWeight: 2,
                                map: map
                            });
                            truckPaths.push(path);
                        }

                        // Add info window
                        const statusText = truck.status === 'en_route' ? 'En Route' : 
                                         truck.status === 'collecting' ? 'Collecting' : 'Idle';

                        const infoWindow = new google.maps.InfoWindow({
                            content: `
                                <div style="padding: 10px;">
                                    <h6><i class="bi bi-truck"></i> <strong>${truck.truck_name}</strong></h6>
                                    <p class="mb-1"><strong>Status:</strong> ${statusText}</p>
                                    <p class="mb-0"><strong>Driver:</strong> ${truck.driver_name || 'N/A'}</p>
                                </div>
                            `
                        });

                        marker.addListener('click', () => {
                            infoWindow.open(map, marker);
                        });

                        const statusBadge = truck.status === 'en_route' ? 'primary' : 
                                          truck.status === 'collecting' ? 'warning' : 'secondary';

                        trucksHTML += `
                            <div class="mb-2 p-2 bg-light rounded">
                                <strong>${truck.truck_name}</strong>
                                <span class="badge bg-${statusBadge} float-end">${statusText}</span>
                            </div>
                        `;
                    });

                    document.getElementById('trucksList').innerHTML = trucksHTML;
                });
        }

        function updateTruckPositions() {
            // Clear old paths
            truckPaths.forEach(path => path.setMap(null));
            truckPaths = [];
            
            loadTrucks();
        }

        function showAssignModal(binId, binName, fillLevel) {
            selectedBinId = binId;
            document.getElementById('selectedBinName').textContent = binName;
            document.getElementById('selectedBinLevel').innerHTML = `<strong>${fillLevel}%</strong>`;
            
            // Load available trucks
            fetch('api_trucks.php')
                .then(response => response.json())
                .then(data => {
                    const idleTrucks = data.filter(t => t.status === 'idle');
                    let trucksHTML = '';
                    
                    if (idleTrucks.length === 0) {
                        trucksHTML = '<p class="text-danger">No available trucks. All trucks are currently assigned.</p>';
                    } else {
                        idleTrucks.forEach(truck => {
                            trucksHTML += `
                                <button class="btn btn-outline-primary truck-btn" onclick="assignTruck(${truck.id}, '${truck.truck_name}')">
                                    <i class="bi bi-truck"></i> ${truck.truck_name}
                                </button>
                            `;
                        });
                    }
                    
                    document.getElementById('availableTrucks').innerHTML = trucksHTML;
                });
            
            assignModal.show();
        }

        function assignTruck(truckId, truckName) {
            const formData = new FormData();
            formData.append('truck_id', truckId);
            formData.append('bin_id', selectedBinId);
            
            fetch('assign_truck.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(`✅ ${truckName} assigned successfully!`);
                    assignModal.hide();
                    loadBins();
                    loadTrucks();
                } else {
                    alert('❌ Error: ' + data.message);
                }
            });
        }
    </script>
</body>
</html>