
<?php

$svgFile = __DIR__ . '/assets/images/maps/floor-1.svg';

if (!is_file($svgFile)) {
    exit('SVG map file not found.');
}

$svgMarkup = file_get_contents($svgFile);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>FCNFLS OCR Location Detection</title>

    <script src="https://cdn.jsdelivr.net/npm/tesseract.js@6/dist/tesseract.min.js"></script>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 24px;
            background: #141414;
            color: #ffffff;
            font-family: Arial, sans-serif;
        }

        .container {
            max-width: 650px;
            margin: 30px auto;
        }

        .card {
            background: #222222;
            border: 1px solid #383838;
            border-radius: 14px;
            padding: 24px;
            margin-bottom: 20px;
        }

        h1 {
            color: #FAB61A;
            font-size: 26px;
        }

        h2 {
            font-size: 18px;
        }

        p {
            color: #bbbbbb;
            line-height: 1.6;
        }

        input[type="file"] {
            width: 100%;
            padding: 18px;
            border: 2px dashed #666666;
            border-radius: 10px;
            color: #ffffff;
            margin: 12px 0;
        }

        button {
            width: 100%;
            background: #FAB61A;
            color: #141414;
            border: none;
            padding: 14px;
            border-radius: 8px;
            font-size: 15px;
            font-weight: bold;
            cursor: pointer;
        }

        button:disabled {
            opacity: 0.5;
            cursor: wait;
        }

        #preview {
            display: none;
            max-width: 100%;
            max-height: 280px;
            margin: 15px auto;
            border-radius: 8px;
        }

        progress {
            width: 100%;
            height: 12px;
            accent-color: #FAB61A;
        }

        #status {
            color: #FAB61A;
        }

        #recognizedText {
            background: #141414;
            padding: 16px;
            border-radius: 8px;
            white-space: pre-wrap;
            overflow-wrap: anywhere;
        }

        .result-row {
            display: flex;
            justify-content: space-between;
            gap: 20px;
            padding: 12px 0;
            border-bottom: 1px solid #383838;
        }

        .result-row strong {
            text-align: right;
        }

        .success {
            color: #4ade80;
        }
        .destination-section {
            background: #222222;
            padding: 20px;
            border-radius: 12px;
            margin-top: 20px;
            color: white;
        }

        .destination-section h2 {
            color: #FAB61A;
            margin-bottom: 15px;
        }

        #destinationSelect {
            width: 100%;
            padding: 12px;
            margin-top: 10px;
            border-radius: 6px;
            border: 1px solid #555;
            background: #333;
            color: white;
        }

        #routeButton {
            width: 100%;
            padding: 12px;
            margin-top: 15px;
            background: #FAB61A;
            color: black;
            border: none;
            border-radius: 6px;
            font-weight: bold;
            cursor: pointer;
        }

        #routeButton:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        #routeStatus {
            margin-top: 15px;
        }
        .navigation-map-section {
            background: #222222;
            padding: 25px;
            border-radius: 15px;
            margin-top: 25px;
        }

        .navigation-map-section h2 {
            color: #FAB61A;
            margin-top: 0;
        }

        #map-container {
            width: 100%;
            background: #F6F4EF;
            border-radius: 12px;
            overflow: hidden;
            margin-top: 20px;
        }

        #map-container svg {
            display: block;
            width: 100%;
            height: auto;
        }

        .map-legend {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            margin-top: 15px;
            font-size: 14px;
        }
    </style>
</head>

<body>

<div class="container">

    <h1>FCNFLS Location Detection</h1>

    <p>
        Identify your current indoor location
        using room signage recognition.
    </p>

    <div class="card">

        <h2>Step 1 — Upload Room Sign</h2>

        <p>
            Upload a clear photograph of a laboratory,
            lecture hall or lecturer's office sign.
        </p>

        <input type="file"
               id="imageInput"
               accept="image/*">

        <img id="preview" alt="Uploaded room sign">

        <button id="scanButton" disabled>
            Recognize My Location
        </button>

        <p id="status" aria-live="polite">
            Waiting for an image...
        </p>

        <progress id="progressBar"
                  value="0"
                  max="100"></progress>

    </div>

    <div class="card">

        <h2>Step 2 — Recognized Text</h2>

        <div id="recognizedText">
            No text recognized yet.
        </div>

    </div>

    <div class="card">

        <h2>Step 3 — Detected Location</h2>

        <div class="result-row">
            <span>Room Name</span>
            <strong id="roomName">--</strong>
        </div>

        <div class="result-row">
            <span>Floor</span>
            <strong id="floorLevel">--</strong>
        </div>

        <div class="result-row">
            <span>Node ID</span>
            <strong id="nodeId">--</strong>
        </div>

        <div class="result-row">
            <span>SVG X Coordinate</span>
            <strong id="coordinateX">--</strong>
        </div>

        <div class="result-row">
            <span>SVG Y Coordinate</span>
            <strong id="coordinateY">--</strong>
        </div>

        <p id="matchStatus" aria-live="polite"></p>

    </div>
    <div class="destination-section">

        <h2>Select Destination</h2>

        <label for="destinationSelect">
            Where do you want to go?
        </label>

        <select id="destinationSelect">
            <option value="">
                -- Select Destination --
            </option>
        </select>

        <button id="routeButton" disabled>
            Show Route
        </button>

        <p id="routeStatus"></p>

    </div>
    <div class="navigation-map-section">

        <h2>Navigation Map</h2>

        <p>Level 1 - FCNFLS</p>

        <div class="map-legend">
            <span>🔵 Current Location</span>
            <span>🟢 Destination</span>
            <span>🔴 Navigation Route</span>
        </div>

        <div id="map-container">

            <?= $svgMarkup ?>

        </div>

    </div>

</div>

<script>

const imageInput = document.getElementById("imageInput");
const scanButton = document.getElementById("scanButton");
const preview = document.getElementById("preview");
const status = document.getElementById("status");
const progressBar = document.getElementById("progressBar");

let previewURL = null;

// Display uploaded image
imageInput.addEventListener("change", function () {

    const file = imageInput.files[0];

    if (previewURL) {
        URL.revokeObjectURL(previewURL);
        previewURL = null;
    }

    if (!file) {
        preview.style.display = "none";
        scanButton.disabled = true;
        return;
    }

    previewURL = URL.createObjectURL(file);

    preview.src = previewURL;
    preview.style.display = "block";

    scanButton.disabled = false;
    status.textContent = "Image ready for recognition.";

    clearLocation();
});

// Normalize text before comparison
function normalizeText(text) {

    return String(text || "")
        .normalize("NFKC")
        .toLowerCase()
        .replace(/[^\p{L}\p{N}]+/gu, " ")
        .replace(/\s+/g, " ")
        .trim();
}

// Clear previous location result
function clearLocation() {

    [
        "roomName",
        "floorLevel",
        "nodeId",
        "coordinateX",
        "coordinateY"
    ].forEach(id => {
        document.getElementById(id).textContent = "--";
    });

    document.getElementById("matchStatus").textContent = "";
    document.getElementById("recognizedText").textContent =
        "No text recognized yet.";

    progressBar.value = 0;
}

// Retrieve saved navigation graph
async function loadNavigationData() {

    const jsonPath = "navigation-update/data/floor-1-navigation.json";

    const fullURL = new URL(
        jsonPath,
        window.location.href
    ).href;

    console.log("Loading JSON from:", fullURL);

    const response = await fetch(fullURL, {
        cache: "no-store"
    });

    console.log("HTTP Status:", response.status);

    if (!response.ok) {
        throw new Error(
            "HTTP " + response.status +
            " | URL: " + fullURL
        );
    }

    const data = await response.json();

    console.log("Loaded JSON:", data);

    if (!Array.isArray(data.nodes)) {
        throw new Error("Invalid navigation JSON.");
    }

    return data;
}

// Find matching room using saved node labels
function findMatchingNodes(text, navigationData) {

    const recognized = normalizeText(text);

    // Automatically retrieve all named nodes from JSON
    const candidates = navigationData.nodes.filter(node =>
        normalizeText(node.label || "") !== ""
    );

    // Find exact matches first
    const exactMatches = candidates.filter(node =>
        normalizeText(node.label) === recognized
    );

    if (exactMatches.length > 0) {
        return exactMatches;
    }

    // Find matching labels within recognized text
    return candidates.filter(node => {

        const label = normalizeText(node.label);

        return (" " + recognized + " ")
            .includes(" " + label + " ");

    });
}

// Display matching node information
function displayLocation(node, floor) {

    document.getElementById("roomName")
        .textContent = node.label;

    document.getElementById("floorLevel")
        .textContent = "Level " + floor;

    document.getElementById("nodeId")
        .textContent = node.id;

    document.getElementById("coordinateX")
        .textContent = node.x;

    document.getElementById("coordinateY")
        .textContent = node.y;

    const matchStatus =
        document.getElementById("matchStatus");

    matchStatus.textContent =
        "Matching room found. Confirm that this is your location.";

    matchStatus.className = "success";
}

// Start OCR recognition
scanButton.addEventListener("click", async function () {
    currentNode = null;
    savedNavigationData = null;

    destinationSelect.innerHTML =
        '<option value="">-- Select Destination --</option>';

    routeButton.disabled = true;
    routeStatus.textContent = "";
    const file = imageInput.files[0];

    if (!file) {
        return;
    }

    let worker = null;

    clearLocation();

    scanButton.disabled = true;
    imageInput.disabled = true;

    status.textContent = "Initializing OCR...";

    try {

        // Load existing navigation JSON
        const navigationData = await loadNavigationData();

        // Initialize Tesseract OCR
        worker = await Tesseract.createWorker(
            "eng",
            1,
            {
                logger: message => {

                    if (message.status === "recognizing text") {

                        const percentage = Math.round(
                            message.progress * 100
                        );

                        progressBar.value = percentage;

                        status.textContent =
                            "Recognizing text... " +
                            percentage + "%";
                    }
                }
            }
        );

        // Recognize uploaded image
        const result = await worker.recognize(file);

        const recognizedText = result.data.text;

        document.getElementById("recognizedText")
            .textContent = recognizedText || "No text detected.";

        status.textContent = "Searching navigation data...";

        // Match recognized text with saved nodes
        const matches = findMatchingNodes(
            recognizedText,
            navigationData
        );
        

        if (matches.length === 1) {
            currentNode = matches[0];
            savedNavigationData = navigationData;

            displayLocation(
                matches[0],
                navigationData.floor
            );
            populateDestinations(navigationData);
            showUserLocation(matches[0]);
            status.textContent = "Room match found.";

        } else if (matches.length > 1) {

            status.textContent =
                "Multiple matching rooms found. " +
                "Please upload a clearer sign.";

            document.getElementById("matchStatus")
                .textContent = matches
                    .map(node => node.label)
                    .join(", ");

        } else {

            status.textContent =
                "No matching room found.";

            document.getElementById("matchStatus")
                .textContent =
                    "Check the room label in your saved navigation JSON.";
        }

        progressBar.value = 100;

    } catch (error) {

        status.textContent = "Error: " + error.message;

        console.error(error);

    } finally {

        if (worker) {
            try {
                await worker.terminate();
            } catch (error) {
                console.error(error);
            }
        }

        scanButton.disabled = false;
        imageInput.disabled = false;
    }
});
//automatically enable Show Route button depending on wether the current location & destination have been selected
// Enable Show Route button when destination is selected
destinationSelect.addEventListener("change", () => {

    routeButton.disabled =
        !currentNode || !destinationSelect.value;

});


// Generate route when Show Route button is clicked
routeButton.addEventListener("click", () => {

    // Check current location
    if (!currentNode || !savedNavigationData) {

        alert("Please recognize your current location first.");
        return;

    }

    // Retrieve selected destination
    const destinationId = destinationSelect.value;

    if (!destinationId) {

        alert("Please select a destination.");
        return;

    }

    // Generate route using BFS
    const route = findRoute(
        currentNode.id,
        destinationId,
        savedNavigationData
    );

    // Check whether a route exists
    if (route.length === 0) {

        routeStatus.textContent =
            "No connected route found.";

        return;

    }

    // Display generated route
    routeStatus.textContent =
        "Route found: " + route.join(" → ");

    console.log("Current location:", currentNode.id);
    console.log("Destination:", destinationId);
    console.log("Generated route:", route);
    // Display navigation route on SVG
    drawRoute(route, savedNavigationData);
    autoZoomToRoute(route, savedNavigationData);

});

// ==========================================
// AUTOMATIC ZOOM TO GENERATED ROUTE
// ==========================================

function autoZoomToRoute(route, navigationData) {

    const svg = document.querySelector("#map-container svg");

    if (!svg) return;

    // Retrieve all nodes involved in the route
    const routeNodes = route.map(id =>
        navigationData.nodes.find(node => node.id === id)
    ).filter(Boolean);

    if (routeNodes.length === 0) return;

    // Retrieve route coordinates
    const xCoordinates = routeNodes.map(node => node.x);
    const yCoordinates = routeNodes.map(node => node.y);

    // Add space around the route
    const padding = 60;

    const minX = Math.min(...xCoordinates) - padding;
    const minY = Math.min(...yCoordinates) - padding;

    const maxX = Math.max(...xCoordinates) + padding;
    const maxY = Math.max(...yCoordinates) + padding;

    // Calculate zoom area
    const width = maxX - minX;
    const height = maxY - minY;

    // Automatically focus on the route
    animateViewBox(svg, [
        minX,
        minY,
        width,
        height
    ]);

}
// ==========================================
// SMOOTH SVG ZOOM ANIMATION
// ==========================================

let zoomAnimationFrame = null;

function animateViewBox(svg, targetViewBox) {

    // Cancel previous zoom animation
    if (zoomAnimationFrame !== null) {
        cancelAnimationFrame(zoomAnimationFrame);
    }

    const current = svg.viewBox.baseVal;

    const startViewBox = [
        current.x,
        current.y,
        current.width,
        current.height
    ];

    const duration = 1000;
    const startTime = performance.now();

    function animate(currentTime) {

        const progress = Math.min(
            (currentTime - startTime) / duration,
            1
        );

        // Smooth acceleration and deceleration
        const ease = progress * progress *
            (3 - 2 * progress);

        const animatedViewBox = startViewBox.map(
            (value, index) =>
                value +
                (targetViewBox[index] - value) * ease
        );

        svg.setAttribute(
            "viewBox",
            animatedViewBox.join(" ")
        );

        if (progress < 1) {

            zoomAnimationFrame =
                requestAnimationFrame(animate);

        } else {

            zoomAnimationFrame = null;

        }

    }

    zoomAnimationFrame =
        requestAnimationFrame(animate);

}

function showUserLocation(node) {

    const svg = document.querySelector("#map-container svg");

    if (!svg) {
        console.error("SVG map not found.");
        return;
    }

    // Remove previous location marker
    const oldMarker = svg.querySelector("#user-location");

    if (oldMarker) {
        oldMarker.remove();
    }

    // Create new location marker
    const marker = document.createElementNS(
        "http://www.w3.org/2000/svg",
        "circle"
    );

    marker.setAttribute("id", "user-location");
    marker.setAttribute("cx", node.x);
    marker.setAttribute("cy", node.y);
    marker.setAttribute("r", "8");
    marker.setAttribute("fill", "#2563EB");
    marker.setAttribute("stroke", "#FFFFFF");
    marker.setAttribute("stroke-width", "3");
    marker.setAttribute("pointer-events", "none");

    svg.appendChild(marker);
}
function populateDestinations(navigationData) {

    destinationSelect.innerHTML =
        '<option value="">-- Select Destination --</option>';

    const rooms = navigationData.nodes.filter(node =>
        node.type === "door" &&
        node.label &&
        node.id !== currentNode?.id
    );

    rooms.sort((a, b) =>
        a.label.localeCompare(b.label)
    );

    rooms.forEach(room => {

        const option = document.createElement("option");

        option.value = room.id;
        option.textContent = room.label;

        destinationSelect.appendChild(option);

    });

    routeButton.disabled = true;
}
function drawRoute(route, navigationData) {

    const svg = document.querySelector("#map-container svg");

    if (!svg) {
        console.error("SVG map not found.");
        return;
    }

    // Remove previous navigation route
    svg.querySelector("#navigation-route")?.remove();

    // Remove previous destination marker
    svg.querySelector("#destination-marker")?.remove();

    // Retrieve coordinates from JSON
    const routeNodes = route.map(id =>
        navigationData.nodes.find(node => node.id === id)
    );

    if (routeNodes.some(node => !node)) {
        console.error("Invalid route node.");
        return;
    }

    if (routeNodes.length === 0) return;

    const points = routeNodes.map(node =>
        `${node.x},${node.y}`
    ).join(" ");

    // Create SVG navigation line
    const routeLine = document.createElementNS(
        "http://www.w3.org/2000/svg",
        "polyline"
    );

    routeLine.setAttribute("id", "navigation-route");
    routeLine.setAttribute("points", points);
    routeLine.setAttribute("fill", "none");
    routeLine.setAttribute("stroke", "#E63946");
    routeLine.setAttribute("stroke-width", "5");
    routeLine.setAttribute("stroke-linecap", "round");
    routeLine.setAttribute("stroke-linejoin", "round");
    routeLine.setAttribute("pointer-events", "none");

    svg.appendChild(routeLine);

    // Get destination node
    const destination = routeNodes[routeNodes.length - 1];

    // Create destination marker
    const marker = document.createElementNS(
        "http://www.w3.org/2000/svg",
        "circle"
    );

    marker.setAttribute("id", "destination-marker");
    marker.setAttribute("cx", destination.x);
    marker.setAttribute("cy", destination.y);
    marker.setAttribute("r", "8");
    marker.setAttribute("fill", "#16A34A");
    marker.setAttribute("stroke", "#FFFFFF");
    marker.setAttribute("stroke-width", "3");
    marker.setAttribute("pointer-events", "none");

    svg.appendChild(marker);

    // Display current location above route
    showUserLocation(routeNodes[0]);
}
</script>
<script src="navigation-update/js/routing.js"></script>
</body>
</html>
