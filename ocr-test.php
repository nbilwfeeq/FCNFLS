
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

    if (!recognized) {
        return [];
    }

    return navigationData.nodes.filter(node => {

        // Only recognize room entrance nodes
        if (node.type !== "door") {
            return false;
        }

        const roomLabel = normalizeText(node.label);

        if (!roomLabel) {
            return false;
        }

        // Match complete words rather than partial words
        return (" " + recognized + " ").includes(
            " " + roomLabel + " "
        );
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

            displayLocation(
                matches[0],
                navigationData.floor
            );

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

</script>

</body>
</html>
