
<?php

$svgFile = __DIR__ . '/assets/images/maps/floor-1.svg';
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';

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

    <title>FCNFLS | NAVIGATE YOUR WAY</title>
    <!-- FCNFLS Favicon -->
    <link rel="icon" type="image/png" href="assets/images/branding/favicon.png">
    <link rel="apple-touch-icon" href="assets/images/branding/favicon.png">

    <script src="https://cdn.jsdelivr.net/npm/tesseract.js@6/dist/tesseract.min.js"></script>

    <style>
:root{color-scheme:dark;--gold:#fab61a;--panel:#202124;--muted:#b8bbc2;--border:#393b40}*{box-sizing:border-box}body{margin:0;background:#141517;color:#f5f5f5;font:15px/1.55 system-ui,Arial,sans-serif} .container{max-width:1500px;margin:auto;padding:24px}header{display:flex;align-items:center;gap:14px;margin-bottom:24px}.brand{background:var(--gold);color:#151515;border-radius:12px;padding:12px;font-size:24px;font-weight:800}h1,h2,p{margin:0}h1{font-size:25px}h2{font-size:17px}p,.muted{color:var(--muted)}.steps{display:flex;gap:12px;margin-bottom:20px;flex-wrap:wrap}.step{flex:1;min-width:110px;border-bottom:3px solid var(--border);padding:8px 0;color:var(--muted);font-size:13px}.step.active{border-color:var(--gold);color:var(--gold)}.layout{display:grid;grid-template-columns:minmax(290px,350px) minmax(0,1fr);gap:20px;align-items:start}.sidebar{display:grid;gap:14px}.card,.navigation-map-section{background:var(--panel);border:1px solid var(--border);border-radius:16px;padding:20px;min-width:0}.card h2{margin-bottom:10px}.card p{font-size:13px;margin:8px 0}label{display:block;font-size:13px;color:var(--muted)}input,select,button{font:inherit}input[type=file],select{width:100%;padding:12px;border:1px solid #555;border-radius:9px;background:#17181b;color:#fff;margin:10px 0}input[type=file]{border-style:dashed}button{background:var(--gold);color:#141414;border:0;border-radius:9px;padding:12px 15px;font-weight:700;cursor:pointer;min-height:44px;width:100%}button:disabled{opacity:.45;cursor:not-allowed}button:focus-visible,input:focus-visible,select:focus-visible,summary:focus-visible{outline:3px solid #fbd67a;outline-offset:3px}.secondary{background:#303238;color:#fff;border:1px solid #50535a;width:auto;font-size:13px}#preview{display:none;max-width:100%;max-height:130px;object-fit:contain;margin:10px auto;border-radius:8px}progress{width:100%;height:8px;accent-color:var(--gold)}#status{color:var(--gold)}.location{border-left:3px solid #60a5fa;padding:8px 12px;background:#17181b;border-radius:6px;margin:12px 0;overflow-wrap:anywhere}#roomName{display:block;font-size:16px}#floorLevel{font-size:13px;color:var(--muted)}.success{color:#4ade80!important}details{font-size:12px;color:var(--muted)}summary{cursor:pointer}#recognizedText{white-space:pre-wrap;overflow-wrap:anywhere}.result-row{display:flex;justify-content:space-between;gap:10px;padding:5px 0}.map-header{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap}.map-header p{font-size:13px}.map-actions{display:flex;gap:8px;flex-wrap:wrap}#map-container{margin-top:18px;background:#f6f4ef;border-radius:12px;overflow:hidden;aspect-ratio:1140/665}#map-container svg{display:block;width:100%;height:100%}.map-legend{display:flex;gap:16px;flex-wrap:wrap;margin-top:14px;font-size:13px;color:var(--muted)}.dot{display:inline-block;width:10px;height:10px;border-radius:50%;margin-right:6px}.map-tip{margin-top:12px;font-size:13px}#routeStatus{color:#fbd67a} @media(max-width:800px){.container{padding:14px}.layout{grid-template-columns:1fr}.card,.navigation-map-section{padding:15px}h1{font-size:21px}.steps{gap:8px}.step{min-width:85px}.map-actions{width:100%}}

.route-reveal { stroke-dasharray: 100 100; stroke-dashoffset: 100; animation: route-reveal 1.25s ease-out forwards; }
.route-arrows { opacity: 0; animation: route-arrows .25s 1.25s forwards; }
@keyframes route-reveal { to { stroke-dashoffset: 0; } }
@keyframes route-arrows { to { opacity: 1; } }
@media (prefers-reduced-motion: reduce) { .route-reveal { animation:none; stroke-dashoffset:0; } .route-arrows { animation:none; opacity:1; } }


:root{--gold:#f4c44e;--panel:#202723;--border:#414b43;--muted:#c0c9c0}
body{background:#131b17}header{border-bottom:1px solid var(--border);padding-bottom:20px}.brand{border-radius:4px 18px 4px 18px;background:#f4c44e;color:#18241d}header p{font-size:11px;letter-spacing:.15em;margin-top:4px}.step{border:1px solid var(--border);border-radius:5px;padding:10px 12px}.step.active{background:#f4c44e;color:#172019;border-color:#f4c44e}.card,.navigation-map-section{border-radius:6px 22px 6px 22px}.location{border-left-color:#a6e5ce;background:#15221c}button{border-radius:5px 14px 5px 14px}.secondary{background:#29372e;border-color:#526256}#map-container{border:2px solid #66766a;border-radius:5px 16px 5px 16px}.map-legend{padding:12px;background:#17231c;border-radius:8px}.route-key{display:inline-block;width:22px;height:8px;background:#f4c44e;border:1px solid #342b17;border-radius:4px;margin-right:6px}.checkpoint-label{font:700 6px system-ui,sans-serif;fill:#172019;text-anchor:middle;dominant-baseline:central}.map-tip{line-height:1.6}

.beacon-ring{animation:beacon 2s ease-out infinite;transform-box:fill-box;transform-origin:center}.checkpoint-hit{cursor:pointer;pointer-events:all}.checkpoint-hit:focus-visible circle,.checkpoint-hit.selected circle{stroke:#087f75;stroke-width:3}.checkpoint-panel{margin-top:16px;border-top:1px solid var(--border);padding-top:14px}.checkpoint-buttons{display:flex;flex-wrap:wrap;gap:8px;margin:10px 0}.checkpoint-buttons button{width:auto;background:#29372e;color:white;border:1px solid #526256}.checkpoint-buttons button[aria-pressed=true]{background:var(--gold);color:#172019}.map-label{font:700 6px system-ui,sans-serif;fill:white;text-anchor:middle;paint-order:stroke;stroke-width:3;stroke-linejoin:round}@keyframes beacon{from{transform:scale(.7);opacity:.55}to{transform:scale(1.8);opacity:0}}@media(prefers-reduced-motion:reduce){.beacon-ring{animation:none;opacity:.25}}
</style></head><body><div class="container">
    <!-- EXISTING NAVBAR -->

<?php //include __DIR__ . '/includes/navbar.php'; ?>
<header><!--<img src="assets/images/branding/ftmk-white.png" alt="Description of the image" width="200" height="100"><!--<div class="brand" aria-hidden="true">W</div>--><div><h1>FCNFLS</h1><p>LEVEL 01</p></div></header>
<nav class="steps" aria-label="Navigation steps"><div class="step active">01 · Identify location</div><div class="step" id="step2">02 · Choose destination</div><div class="step" id="step3">03 · Get directions</div></nav>
<main class="layout"><aside class="sidebar">
<section class="card"><h2>1. Where are you?</h2><p>Upload a clear photo of a nearby room sign.</p><label for="imageInput">Room sign photo</label><input type="file" id="imageInput" accept="image/*"><img id="preview" alt="Uploaded room sign"><button id="scanButton" disabled>Locate from room sign</button><p id="status" aria-live="polite">Choose a photo to begin.</p><progress id="progressBar" value="0" max="100" aria-label="Recognition progress"></progress><div class="location"><span class="muted">Detected location</span><strong id="roomName">Not identified yet</strong><span id="floorLevel">--</span></div><p id="matchStatus" aria-live="polite"></p></section>
<section class="card"><h2>2. Where are you going?</h2><label for="destinationSelect">Destination</label><select id="destinationSelect" disabled><option value="">Choose a destination</option></select><button id="routeButton" disabled>Find my path</button><p id="routeStatus" aria-live="polite"></p></section>
<details class="card"><summary>Technical details</summary><p>Recognized text</p><div id="recognizedText">No text recognized yet.</div><div class="result-row">Node ID <strong id="nodeId">--</strong></div><div class="result-row">SVG X <strong id="coordinateX">--</strong></div><div class="result-row">SVG Y <strong id="coordinateY">--</strong></div></details>
</aside><section class="navigation-map-section"><div class="map-header"><div><h2>Explore the faculty</h2><p>Level 1 · Indoor navigation</p></div><div class="map-actions"><button class="secondary" id="reset-map-view" type="button">Overview</button><button class="secondary" id="clear-route" type="button">Clear route</button></div></div><div id="map-container"><?= $svgMarkup ?></div><div class="map-legend"><span><i class="dot" style="background:#087f75;border:1px solid white"></i>Starting location</span><span><i class="dot" style="background:#a23b58"></i>Destination</span><span><i class="route-key"></i>Follow the gold trail</span></div><p class="map-tip">Identify your location, select a destination, then follow the highlighted route. Numbered checkpoints mark selected turns, not live progress. Your location is based on the scanned sign, not live tracking.</p><section id="checkpoint-panel" class="checkpoint-panel" hidden><h2>Route checkpoints</h2><p class="muted">Select a point to inspect it. This does not update your location.</p><div id="checkpoint-buttons" class="checkpoint-buttons"></div><p id="checkpoint-info" aria-live="polite"></p></section></section></main></div>
<script src="navigation-update/js/routing.js"></script>
<script>

const imageInput = document.getElementById("imageInput");
const scanButton = document.getElementById("scanButton");
const preview = document.getElementById("preview");
const status = document.getElementById("status");
const progressBar = document.getElementById("progressBar");

let previewURL = null;
let currentNode = null;
let savedNavigationData = null;
const destinationSelect = document.getElementById("destinationSelect");
const routeButton = document.getElementById("routeButton");
const routeStatus = document.getElementById("routeStatus");
const mapSvg = document.querySelector("#map-container svg");
const originalViewBox = mapSvg ? Array.from([mapSvg.viewBox.baseVal.x, mapSvg.viewBox.baseVal.y, mapSvg.viewBox.baseVal.width, mapSvg.viewBox.baseVal.height]) : [0,0,1140,665];
const checkpointPanel = document.getElementById("checkpoint-panel");
const checkpointButtons = document.getElementById("checkpoint-buttons");
const checkpointInfo = document.getElementById("checkpoint-info");
function svgElement(tag, attrs) {
    const el = document.createElementNS("http://www.w3.org/2000/svg", tag);
    for (const [key,value] of Object.entries(attrs)) el.setAttribute(key,value);
    return el;
}
function selectCheckpoint(index, description) {
    checkpointButtons.querySelectorAll("button").forEach((button,i)=>button.setAttribute("aria-pressed", String(i===index)));
    mapSvg?.querySelectorAll(".checkpoint-hit").forEach(el=>el.classList.toggle("selected", Number(el.dataset.index)===index));
    checkpointInfo.textContent=description;
}
function addCheckpointButton(label, description) {
    const index=checkpointButtons.children.length;
    const button=document.createElement("button");
    button.type="button"; button.textContent=label; button.setAttribute("aria-pressed","false");
    button.addEventListener("click",()=>selectCheckpoint(index,description));
    checkpointButtons.appendChild(button);
    return index;
}
function clearRoute() {
    checkpointPanel.hidden=true; checkpointButtons.replaceChildren(); checkpointInfo.textContent="";
    mapSvg?.querySelector("#navigation-route")?.remove();
    mapSvg?.querySelector("#destination-marker")?.remove();
    routeStatus.textContent = "";
    document.getElementById("step3").classList.remove("active");
    if (mapSvg) animateViewBox(mapSvg, originalViewBox);
}
function resetLocationState() {
    currentNode = null;
    savedNavigationData = null;
    destinationSelect.innerHTML = '<option value="">Choose a destination</option>';
    destinationSelect.disabled = true;
    routeButton.disabled = true;
    mapSvg?.querySelector("#user-location")?.remove();
    document.getElementById("step2").classList.remove("active");
    clearRoute();
}
document.getElementById("reset-map-view").addEventListener("click", () => {
    if (mapSvg) animateViewBox(mapSvg, originalViewBox);
});
document.getElementById("clear-route").addEventListener("click", clearRoute);

// Display uploaded image
imageInput.addEventListener("change", function () {

    const file = imageInput.files[0];

    if (previewURL) {
        URL.revokeObjectURL(previewURL);
        previewURL = null;
    }

    resetLocationState();
    clearLocation();
    if (!file) {
        status.textContent = "Choose a photo to begin.";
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
        document.getElementById(id).textContent = id === "roomName" ? "Not identified yet" : "--";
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
    resetLocationState();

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

    status.textContent = "Preparing to identify your location...";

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
                            "Identifying your location... " +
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
            status.textContent = "Location identified. Choose your destination next.";
            destinationSelect.disabled = false;
            document.getElementById("step2").classList.add("active");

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
                    "Try a clearer photo showing the full room name.";
        }

        progressBar.value = 100;

    } catch (error) {

        status.textContent = "Unable to identify your location. Please try again.";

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
    clearRoute();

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

    // Generate route using routing.js (Dijkstra)
    const route = findRoute(
        currentNode.id,
        destinationId,
        savedNavigationData
    );

    // Check whether a route exists
    if (route.length === 0) {

        routeStatus.textContent =
            "No walking route is available to this destination. Please choose another location.";

        return;

    }

    // Display generated route
    routeStatus.textContent =
        "Route ready. Follow the red path to your destination.";
    document.getElementById("step3").classList.add("active");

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
    marker.setAttribute("fill", "#087F75");
    marker.setAttribute("stroke", "#FFFFFF");
    marker.setAttribute("stroke-width", "3");
    marker.setAttribute("pointer-events", "none");

    const locationGroup = document.createElementNS("http://www.w3.org/2000/svg", "g");
    locationGroup.setAttribute("id", "user-location");
    locationGroup.setAttribute("pointer-events", "none");
    marker.removeAttribute("id");
    const center = document.createElementNS("http://www.w3.org/2000/svg", "circle");
    for (const [k,v] of Object.entries({cx:node.x,cy:node.y,r:2.5,fill:"white"})) center.setAttribute(k,v);
    const ring=svgElement("circle",{cx:node.x,cy:node.y,r:12,fill:"#087F75",class:"beacon-ring"});
    const label=svgElement("text",{x:node.x,y:Number(node.y)-13,class:"map-label",stroke:"#087F75"});
    label.textContent="YOU ARE HERE";
    locationGroup.append(ring,marker,center,label);
    svg.appendChild(locationGroup);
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

    // Keep the original graph geometry; round the stroke, not the path.
    const ns = "http://www.w3.org/2000/svg";
    const group = document.createElementNS(ns, "g");
    group.setAttribute("id", "navigation-route");
    group.setAttribute("pointer-events", "none");
    for (const [color, width] of [["#342B17", 8], ["#F4C44E", 5]]) {
        const line = document.createElementNS(ns, "polyline");
        for (const [key, value] of Object.entries({
            points, fill: "none", stroke: color, "stroke-width": width,
            "stroke-linecap": "round", "stroke-linejoin": "round",
            pathLength: 100, class: "route-reveal"
        })) line.setAttribute(key, value);
        group.appendChild(line);
    }
    const arrows = document.createElementNS(ns, "g");
    arrows.setAttribute("class", "route-arrows");
    for (let i = 1; i < routeNodes.length; i++) {
        const a = routeNodes[i - 1], b = routeNodes[i];
        const dx = b.x - a.x, dy = b.y - a.y;
        const length = Math.hypot(dx, dy);
        if (length < 18) continue;
        const count = Math.max(1, Math.floor(length / 35));
        for (let j = 1; j <= count; j++) {
            const t = j / (count + 1);
            const arrow = document.createElementNS(ns, "path");
            arrow.setAttribute("d", "M -2 -1.5 L 1 0 L -2 1.5");
            arrow.setAttribute("transform", `translate(${Number(a.x) + dx*t} ${Number(a.y) + dy*t}) rotate(${Math.atan2(dy,dx)*180/Math.PI})`);
            arrow.setAttribute("fill", "none");
            arrow.setAttribute("stroke", "#342B17");
            arrow.setAttribute("stroke-width", "1.2");
            arrow.setAttribute("stroke-linecap", "round");
            arrow.setAttribute("stroke-linejoin", "round");
            arrows.appendChild(arrow);
        }
    }
    // Number only significant bends, with spacing to avoid crowded labels.
    checkpointButtons.replaceChildren();
    checkpointPanel.hidden=false;
    const startDescription="Starting point: "+routeNodes[0].label+" (last scanned location).";
    addCheckpointButton("Start",startDescription);
    let checkpoint = 0;
    let last = routeNodes[0];
    for (let i = 1; i < routeNodes.length - 1; i++) {
        const a = routeNodes[i-1], b = routeNodes[i], c = routeNodes[i+1];
        const ux=b.x-a.x, uy=b.y-a.y, vx=c.x-b.x, vy=c.y-b.y;
        const angle=Math.abs(Math.atan2(ux*vy-uy*vx, ux*vx+uy*vy));
        if (angle < Math.PI/5 || Math.hypot(b.x-last.x,b.y-last.y)<24 || Math.hypot(b.x-routeNodes.at(-1).x,b.y-routeNodes.at(-1).y)<24) continue;
        const badge=document.createElementNS(ns,"circle");
        for(const [k,v] of Object.entries({cx:b.x,cy:b.y,r:5.5,fill:"#F4C44E",stroke:"#342B17","stroke-width":1.3})) badge.setAttribute(k,v);
        const label=document.createElementNS(ns,"text");
        label.setAttribute("x",b.x); label.setAttribute("y",b.y);
        label.setAttribute("class","checkpoint-label"); label.textContent=++checkpoint;
        const description="Checkpoint "+checkpoint+": "+(b.label ? b.label+" — " : "")+"follow the gold trail through this turn.";
        const index=addCheckpointButton(String(checkpoint).padStart(2,"0"),description);
        const hit=svgElement("g",{class:"checkpoint-hit",tabindex:0,role:"button","aria-label":description});
        hit.dataset.index=index;
        hit.append(badge,label);
        hit.addEventListener("click",()=>selectCheckpoint(index,description));
        hit.addEventListener("keydown",event=>{if(event.key==="Enter"||event.key===" "){event.preventDefault();selectCheckpoint(index,description);}});
        arrows.append(hit); last=b;
    }
    group.appendChild(arrows);
    svg.appendChild(group);

    // Get destination node
    const destination = routeNodes[routeNodes.length - 1];

    const marker=svgElement("g",{id:"destination-marker",transform:`translate(${destination.x} ${destination.y})`,"pointer-events":"none"});
    marker.append(svgElement("path",{d:"M0 0 C-4 -6 -10 -10 -10 -17 A10 10 0 0 1 10 -17 C10 -10 4 -6 0 0Z",fill:"#A23B58",stroke:"white","stroke-width":1.5}));
    marker.append(svgElement("path",{d:"M-3 -12 V-23 H5 L2 -20 L5 -17 H-3",fill:"none",stroke:"white","stroke-width":1.4,"stroke-linejoin":"round"}));
    const endLabel=svgElement("text",{x:0,y:-31,class:"map-label",stroke:"#A23B58"});
    endLabel.textContent="DESTINATION"; marker.append(endLabel);
    svg.appendChild(marker);
    addCheckpointButton("End","Destination: "+destination.label);
    selectCheckpoint(0,startDescription);

    // Display current location above route
    showUserLocation(routeNodes[0]);
}
</script>
</body></html>
