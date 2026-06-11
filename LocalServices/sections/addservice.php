<?php if (!defined('SECURE_DASHBOARD')) exit; ?>
<?php
// Categories (from DB or fallback)
$cats = [];
$res = $conn->query("SELECT DISTINCT category_name FROM service_categories WHERE category_name IS NOT NULL AND category_name!='' ORDER BY category_name");
if ($res) while($r=$res->fetch_assoc()) $cats[]=$r['category_name'];
if (!$cats) $cats = ['Beauty & Wellness','Home Services','Healthcare','Education','Automotive','Technology','Food & Catering','Event Services'];
?>

<style>
#mapPicker {
  height: 400px;
  width: 100%;
  border-radius: 8px;
  margin-bottom: 15px;
}

.map-search-box {
  position: relative;
  margin-bottom: 15px;
}

.map-search-input {
  width: 100%;
  padding: 12px 45px 12px 15px;
  border: 2px solid var(--border-color);
  border-radius: 8px;
  font-size: 14px;
  background: var(--card-bg);
  color: var(--text-primary);
}

.map-search-btn {
  position: absolute;
  right: 5px;
  top: 5px;
  background: var(--primary);
  color: white;
  border: none;
  padding: 8px 15px;
  border-radius: 6px;
  cursor: pointer;
}

.map-search-btn:hover {
  background: var(--primary-dark);
}

.location-info {
  background: var(--light-bg);
  padding: 12px;
  border-radius: 8px;
  margin-top: 10px;
  font-size: 13px;
  color: var(--text-secondary);
}

.location-info strong {
  color: var(--text-primary);
}
</style>

<div class="section-card">
  <h4 class="mb-3"><i class="fas fa-plus me-2"></i>Add Service</h4>
  <form method="post" enctype="multipart/form-data" action="handlers/services_handler.php" class="row g-3">
    <?=csrf_input()?>
    <input type="hidden" name="action" value="create">
    
    <div class="col-md-6">
      <label class="form-label">Service Name</label>
      <input type="text" name="name" class="form-control" required>
    </div>
    
    <div class="col-md-6">
      <label class="form-label">Category</label>
      <select name="category" class="form-select" required>
        <option value="">Select</option>
        <?php foreach($cats as $c): ?><option value="<?=h($c)?>"><?=h($c)?></option><?php endforeach; ?>
      </select>
    </div>
    
    <div class="col-12">
      <label class="form-label">Description</label>
      <textarea name="description" class="form-control" rows="3" required></textarea>
    </div>
    
    <div class="col-md-4">
      <label class="form-label">Price ($)</label>
      <input type="number" step="0.01" min="0" name="price" class="form-control" required>
    </div>
    
    <div class="col-md-4">
      <label class="form-label">Email</label>
      <input type="email" name="email" class="form-control" required>
    </div>
    
    <div class="col-md-4">
      <label class="form-label">Phone</label>
      <input type="tel" name="phone" class="form-control" required>
    </div>
    
    <div class="col-md-6">
      <label class="form-label">Address</label>
      <input type="text" name="address" id="addressInput" class="form-control" required>
    </div>
    
    <div class="col-md-6">
      <label class="form-label">Working Hours</label>
      <input type="text" name="working_hours" class="form-control" placeholder="Mon-Fri: 9AM-5PM" required>
    </div>
    
    <div class="col-12">
      <label class="form-label">Location <small class="text-muted">(Search and click on map to select)</small></label>
      
      <div class="map-search-box">
        <input type="text" id="mapSearch" class="map-search-input" placeholder="Search for a location...">
        <button type="button" class="map-search-btn" onclick="searchLocation()">
          <i class="fas fa-search"></i>
        </button>
      </div>
      
      <div id="mapPicker"></div>
      
      <div class="location-info" id="locationInfo" style="display: none;">
        <i class="fas fa-map-marker-alt me-2"></i>
        <strong>Selected Location:</strong> <span id="selectedCoords"></span>
      </div>
      
      <input type="hidden" name="location_link" id="locationLink">
    </div>
    
    <div class="col-md-6">
      <label class="form-label">Service Image</label>
      <input type="file" name="profile_image" class="form-control" accept="image/*">
    </div>
    
    <div class="col-12">
      <button type="submit" class="btn btn-primary"><i class="fas fa-plus me-2"></i>Add Service</button>
    </div>
  </form>
</div>

<!-- Leaflet CSS -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

<!-- Leaflet JS -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
let map;
let marker;
let selectedLat = null;
let selectedLng = null;

// Initialize map
document.addEventListener('DOMContentLoaded', function() {
  // Default center (you can change this to your preferred location)
  const defaultLat = 33.8547; // Lebanon coordinates
  const defaultLng = 35.8623;
  
  map = L.map('mapPicker').setView([defaultLat, defaultLng], 13);
  
  // Add OpenStreetMap tiles
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
    maxZoom: 19
  }).addTo(map);
  
  // Add click event to map
  map.on('click', function(e) {
    selectLocation(e.latlng.lat, e.latlng.lng);
  });
  
  // Try to get user's current location
  if (navigator.geolocation) {
    navigator.geolocation.getCurrentPosition(function(position) {
      map.setView([position.coords.latitude, position.coords.longitude], 13);
    });
  }
});

function selectLocation(lat, lng) {
  selectedLat = lat;
  selectedLng = lng;
  
  // Remove existing marker
  if (marker) {
    map.removeLayer(marker);
  }
  
  // Add new marker
  marker = L.marker([lat, lng]).addTo(map);
  
  // Update hidden input with Google Maps link
  const googleMapsLink = `https://www.google.com/maps?q=${lat},${lng}`;
  document.getElementById('locationLink').value = googleMapsLink;
  
  // Show location info
  document.getElementById('locationInfo').style.display = 'block';
  document.getElementById('selectedCoords').textContent = `${lat.toFixed(6)}, ${lng.toFixed(6)}`;
  
  // Reverse geocode to get address (optional)
  fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}`)
    .then(response => response.json())
    .then(data => {
      if (data.display_name && !document.getElementById('addressInput').value) {
        document.getElementById('addressInput').value = data.display_name;
      }
    })
    .catch(err => console.log('Geocoding error:', err));
}

function searchLocation() {
  const searchTerm = document.getElementById('mapSearch').value;
  
  if (!searchTerm) {
    alert('Please enter a location to search');
    return;
  }
  
  // Use Nominatim API for geocoding
  fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(searchTerm)}`)
    .then(response => response.json())
    .then(data => {
      if (data && data.length > 0) {
        const result = data[0];
        const lat = parseFloat(result.lat);
        const lng = parseFloat(result.lon);
        
        // Move map to location
        map.setView([lat, lng], 15);
        
        // Select the location
        selectLocation(lat, lng);
      } else {
        alert('Location not found. Please try a different search term.');
      }
    })
    .catch(err => {
      console.error('Search error:', err);
      alert('Error searching for location. Please try again.');
    });
}

// Allow Enter key to search
document.getElementById('mapSearch').addEventListener('keypress', function(e) {
  if (e.key === 'Enter') {
    e.preventDefault();
    searchLocation();
  }
});
</script>