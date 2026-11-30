<?php
session_start();
// Before public deployment, enforce your existing administrator authentication here.
$_SESSION['navigation_token'] ??= bin2hex(random_bytes(32));
/* FCNFLS - Level 1 Navigation Graph Editor */
$svgFile = dirname(__DIR__) . '../../assets/images/maps/floor-1.svg';
if (!is_file($svgFile)) {
    http_response_code(500);
    exit('Level 1 SVG not found.');
}
$svgMarkup = file_get_contents($svgFile);
if (preg_match(
    '~<\s*(script|foreignObject)\b|\bon\w+\s*=~i',
    $svgMarkup
)) {
    http_response_code(500);
    exit('Unsupported SVG content.');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>FCNFLS | Navigation Route Editor</title>
<style>
* {
    box-sizing: border-box;
}
body {
    margin: 0;
    background: #141414;
    color: #f5f5f5;
    font-family: Arial, sans-serif;
}
main {
    max-width: 1500px;
    margin: auto;
    padding: 22px;
}
h1 {
    margin: 0 0 8px;
    font-size: 24px;
}
p {
    color: #bbb;
    line-height: 1.5;
}
.toolbar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
    margin: 16px 0;
}
button, select, input {
    padding: 10px;
    background: #292929;
    color: white;
    border: 1px solid #555;
    border-radius: 8px;
    font: inherit;
}
button {
    cursor: pointer;
}
button:hover {
    background: #444;
}
button.active {
    background: #FAB61A;
    color: #111;
    border-color: #FAB61A;
}
.layout {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 310px;
    gap: 16px;
}
#viewport {
    position: relative;
    height: min(75vh, 780px);
    min-height: 450px;
    overflow: hidden;
    border-radius: 14px;
    background: #F6F4EF;
    cursor: crosshair;
    touch-action: none;
    user-select: none;
}
#map-content {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    transform-origin: 0 0;
}
#map-content > svg {
    display: block;
    width: 100%;
    height: 100%;
}
/* IMPORTANT:
   Disable interaction ONLY on original floor plan.
   Do not disable navigation overlay objects.
*/
#map-content > svg:not(#graph-overlay) {
    pointer-events: none;
}
#map-content > svg:not(#graph-overlay) * {
    pointer-events: none !important;
}
/* Interactive navigation overlay */
#graph-overlay {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    overflow: visible;
    pointer-events: none;
}
#graph-overlay .node {
    pointer-events: all !important;
    cursor: pointer !important;
}
#graph-overlay .edge-hit {
    pointer-events: stroke !important;
    cursor: pointer !important;
}
.panel {
    padding: 20px;
    border: 1px solid #444;
    border-radius: 14px;
    background: #222;
    align-self: start;
}
.panel h2 {
    margin: 0 0 12px;
    font-size: 20px;
}
.panel label {
    display: block;
    margin: 12px 0 5px;
    color: #bbb;
    font-size: 13px;
}
.panel input,
.panel select {
    width: 100%;
}
.panel button {
    width: 100%;
    margin-top: 10px;
}
.status {
    color: #FAB61A;
    font-size: 13px;
}
.small {
    font-size: 12px;
}
#selection-info {
    color: #eee;
    overflow-wrap: anywhere;
}
hr {
    border: 0;
    border-top: 1px solid #444;
    margin: 18px 0;
}
#file-input {
    display: none;
}
@media (max-width: 900px) {
    .layout {
        grid-template-columns: 1fr;
    }
    #viewport {
        height: 60vh;
    }
}
</style>
</head>
<body>
<main>
<h1>FCNFLS · Level 1 Route Editor</h1>
<p>
    Create navigation nodes, connect corridors,
    edit entrances and test the shortest route.
</p>
<div class="toolbar">
    <button id="mode-add" class="active">
        + Add Node
    </button>
    <button id="mode-connect">
        Connect
    </button>
    <button id="mode-select">
        Select / Edit
    </button>
    <button id="mode-delete">
        Delete
    </button>
    <button id="mode-route">
        Test Route
    </button>
    <button id="zoom-out">−</button>
    <strong id="zoom-label">100%</strong>
    <button id="zoom-in">+</button>
    <button id="zoom-reset">
        Reset View
    </button>
</div>
<div class="layout">
    <div id="viewport">
        <div id="map-content">
            <?= $svgMarkup ?>
            <svg id="graph-overlay"></svg>
        </div>
    </div>
    <aside class="panel">
        <h2>Navigation Graph</h2>
        <p id="status" class="status">
            Ready.
        </p>
        <p id="counts" class="small">
            0 nodes · 0 edges
        </p>
        <label for="node-type">
            Node Type
        </label>
        <select id="node-type">
            <option value="corridor">Corridor / Junction</option>
            <option value="door">Room Entrance</option>
            <option value="stairs">Stairs Entrance</option>
            <option value="lift">Lift Entrance</option>
        </select>
        <label for="node-name">
            Node Label
        </label>
        <input
            id="node-name"
            placeholder="Example: Block A Junction"
        >
        <label for="facility-id">
            Linked SVG ID
        </label>
        <select id="facility-id">
            <option value="">None</option>
        </select>
        <p class="small">
            Select a node to edit its information.
            In Select / Edit mode, drag a node
            to adjust its position.
        </p>
        <hr>
        <h2>Selected Node</h2>
        <p id="selection-info" class="small">
            No node selected.
        </p>
        <button id="update-node">
            Update Selected Node
        </button>
        <hr>
        <button id="save-graph" disabled>Save Navigation Graph</button>
        <button id="export-json">
            Export Navigation JSON
        </button>
        <button id="import-json">
            Import Navigation JSON
        </button>
        <input
            type="file"
            id="file-input"
            accept=".json,application/json"
        >
        <p class="small">
            Save your graph to the server. Export JSON for backups.
        </p>
    </aside>
</div>
</main>
<script>
(() => {
    "use strict";
    const SVG_NS = "http://www.w3.org/2000/svg";
    const viewport = document.getElementById("viewport");
    const content = document.getElementById("map-content");
    const svg = content.querySelector(
        "svg:not(#graph-overlay)"
    );
    const overlay = document.getElementById("graph-overlay");
    const status = document.getElementById("status");
    const counts = document.getElementById("counts");
    const selectionInfo =
        document.getElementById("selection-info");
    const typeInput =
        document.getElementById("node-type");
    const nameInput =
        document.getElementById("node-name");
    const facilityInput =
        document.getElementById("facility-id");
    if (!svg || !overlay) {
        console.error("FCNFLS: SVG elements missing.");
        return;
    }
    // ==========================================
    // 1. SVG VIEWBOX
    // ==========================================
    const vb = svg.viewBox.baseVal;
    if (!vb.width || !vb.height) {
        status.textContent = "SVG requires a valid viewBox with positive width and height.";
        return;
    }
    const bounds = {
        x: vb.x,
        y: vb.y,
        width: vb.width,
        height: vb.height
    };
    overlay.setAttribute(
        "viewBox",
        `${bounds.x} ${bounds.y} ${bounds.width} ${bounds.height}`
    );
    overlay.setAttribute(
        "preserveAspectRatio",
        svg.getAttribute("preserveAspectRatio") ||
        "xMidYMid meet"
    );
    // ==========================================
    // 2. GRAPH DATA
    // ==========================================
    let nodes = [];
    let edges = [];
    let nextId = 1;
    let mode = "add";
    let selectedId = null;
    let pendingId = null;
    let routeStartId = null;
    let routePath = [];
    let scale = 1;
    let offsetX = 0;
    let offsetY = 0;
    // ==========================================
    // 3. HELPERS
    // ==========================================
    function clamp(value, min, max) {
        return Math.min(max, Math.max(min, value));
    }
    function nodeById(id) {
        return nodes.find(node => node.id === id);
    }
    function distance(a, b) {
        return Math.hypot(
            a.x - b.x,
            a.y - b.y
        );
    }
    function insideMap(point) {
        return point &&
            point.x >= bounds.x &&
            point.x <= bounds.x + bounds.width &&
            point.y >= bounds.y &&
            point.y <= bounds.y + bounds.height;
    }
    function toSvgPoint(clientX, clientY) {
        const matrix = overlay.getScreenCTM();
        if (!matrix) return null;
        const point = overlay.createSVGPoint();
        point.x = clientX;
        point.y = clientY;
        const result = point.matrixTransform(
            matrix.inverse()
        );
        return {
            x: Number(result.x.toFixed(2)),
            y: Number(result.y.toFixed(2))
        };
    }
    function createSvg(tag, attributes) {
        const element = document.createElementNS(
            SVG_NS,
            tag
        );
        Object.entries(attributes).forEach(
            ([key, value]) => {
                element.setAttribute(key, value);
            }
        );
        return element;
    }
    function edgeExists(a, b) {
        return edges.some(edge =>
            (edge.from === a && edge.to === b) ||
            (edge.from === b && edge.to === a)
        );
    }
    function resetRoute() {
        routePath = [];
        routeStartId = null;
    }
    // ==========================================
    // 4. FACILITY OPTIONS
    // ==========================================
    function populateFacilities() {
        const ids = [...svg.querySelectorAll("[id]")]
            .map(element => element.id)
            .filter(id =>
                /^(room|unavailable|restroom|stairs|lift)-\d+$/
                    .test(id)
            );
        const unique = [...new Set(ids)].sort(
            (a, b) => a.localeCompare(
                b,
                undefined,
                { numeric: true }
            )
        );
        unique.forEach(id => {
            const option = document.createElement("option");
            option.value = id;
            option.textContent = id;
            facilityInput.append(option);
        });
    }
    populateFacilities();
    // ==========================================
    // 5. MODES
    // ==========================================
    const modeButtons = {
        add: document.getElementById("mode-add"),
        connect: document.getElementById("mode-connect"),
        select: document.getElementById("mode-select"),
        delete: document.getElementById("mode-delete"),
        route: document.getElementById("mode-route")
    };

    function setMode(newMode) {
        mode = newMode;
        pendingId = null;
        routeStartId = null;
        Object.entries(modeButtons).forEach(
            ([key, button]) => {
                button.classList.toggle(
                    "active",
                    key === mode
                );
            }
        );
        const messages = {
            add: "Click the map to add a node.",
            connect: "Click two nodes to connect them.",
            select: "Click or drag a node to edit it.",
            delete: "Click a node or connection to delete.",
            route: "Click start node, then destination node."
        };
        status.textContent = messages[mode];
        draw();
    }
    Object.entries(modeButtons).forEach(
        ([key, button]) => {
            button.addEventListener("click", () => {
                setMode(key);
            });
        }
    );
    // ==========================================
    // 6. ADD NODE
    // ==========================================
    function addNode(point) {
        const node = {
            id: `n${nextId++}`,
            x: point.x,
            y: point.y,
            type: typeInput.value,
            label: nameInput.value.trim(),
            svg_id: facilityInput.value || null
        };
        nodes.push(node);
        resetRoute();
        selectNode(node.id);
        status.textContent = `Added ${node.id}`;
        draw();
    }
    // ==========================================
    // 7. SELECT AND EDIT NODE
    // ==========================================
    function selectNode(id) {
        const node = nodeById(id);
        if (!node) return;
        selectedId = id;
        typeInput.value = node.type;
        nameInput.value = node.label || "";
        facilityInput.value = node.svg_id || "";
        selectionInfo.textContent =
            `ID: ${node.id} | ` +
            `X: ${node.x} | ` +
            `Y: ${node.y} | ` +
            `Type: ${node.type}` +
            (node.svg_id
                ? ` | Linked: ${node.svg_id}`
                : "");
        draw();
    }
    document.getElementById("update-node")
    .addEventListener("click", (event) => {

        event.preventDefault();

        console.log("Update button clicked");
        console.log("Selected ID:", selectedId);

        // Check selected node
        if (!selectedId) {
            alert("Please select a node first.");
            return;
        }

        const node = nodeById(selectedId);

        if (!node) {
            alert("Selected node not found.");
            return;
        }

        // Get updated values
        const newLabel = nameInput.value.trim();
        const newType = typeInput.value;
        const newSvgId = facilityInput.value || null;

        console.log("New label:", newLabel);

        // Update existing node
        node.label = newLabel;
        node.type = newType;
        node.svg_id = newSvgId;

        // Reset previous route
        resetRoute();

        // Refresh map and selected information
        selectNode(node.id);

        console.log("Updated node:", node);

        status.textContent =
            `Updated ${node.id}. Please save the graph.`;

        //alert("Node successfully updated!");
        document.getElementById("save-graph").click();

    });
    // ==========================================
    // 8. CONNECT NODES
    // ==========================================
    function connectNodes(a, b) {
        if (a === b) {
            status.textContent =
                "Choose two different nodes.";
            return;
        }
        if (edgeExists(a, b)) {
            status.textContent =
                "Connection already exists.";
            return;
        }
        edges.push({
            from: a,
            to: b
        });
        resetRoute();
        status.textContent =
            `Connected ${a} → ${b}`;
        draw();
    }
    // ==========================================
    // 9. DELETE NODE OR EDGE
    // ==========================================
    function deleteNode(id) {
        nodes = nodes.filter(node =>
            node.id !== id
        );
        edges = edges.filter(edge =>
            edge.from !== id &&
            edge.to !== id
        );
        if (selectedId === id) {
            selectedId = null;
            selectionInfo.textContent =
                "No node selected.";
        }
        pendingId = null;
        resetRoute();
        status.textContent =
            `Deleted ${id}`;
        draw();
    }
    function deleteEdge(edge) {
        edges = edges.filter(item =>
            item !== edge
        );
        resetRoute();
        status.textContent =
            `Deleted connection ${edge.from} - ${edge.to}`;
        draw();
    }
    // ==========================================
    // 10. DIJKSTRA
    // ==========================================
    function shortestPath(start, end) {
        const distances = new Map();
        const previous = new Map();
        const unvisited = new Set();
        nodes.forEach(node => {
            distances.set(node.id, Infinity);
            unvisited.add(node.id);
        });
        distances.set(start, 0);
        while (unvisited.size > 0) {
            let current = null;
            let best = Infinity;
            for (const id of unvisited) {
                if (distances.get(id) < best) {
                    best = distances.get(id);
                    current = id;
                }
            }
            if (current === null) break;
            if (current === end) break;
            unvisited.delete(current);
            const currentNode = nodeById(current);
            edges.forEach(edge => {
                let neighbor = null;
                if (edge.from === current) {
                    neighbor = edge.to;
                } else if (edge.to === current) {
                    neighbor = edge.from;
                }
                if (
                    !neighbor ||
                    !unvisited.has(neighbor)
                ) {
                    return;
                }
                const neighborNode = nodeById(neighbor);
                if (!currentNode || !neighborNode) return;
                const newDistance =
                    distances.get(current) +
                    distance(currentNode, neighborNode);
                if (
                    newDistance <
                    distances.get(neighbor)
                ) {
                    distances.set(
                        neighbor,
                        newDistance
                    );
                    previous.set(
                        neighbor,
                        current
                    );
                }
            });
        }
        if (
            !Number.isFinite(distances.get(end))
        ) {
            return [];
        }
        const path = [];
        let current = end;
        while (current !== undefined) {
            path.unshift(current);
            current = previous.get(current);
        }
        return path[0] === start ? path : [];
    }
    // ==========================================
    // 11. NODE CLICK ACTION
    // ==========================================
    function handleNodeClick(id) {
        
        if (mode === "delete") {
            deleteNode(id);
            return;
        }
        if (mode === "connect") {
            if (!pendingId) {
                pendingId = id;
                status.textContent =
                    `First node: ${id}. Select second node.`;
            } else {
                connectNodes(pendingId, id);
                pendingId = null;
            }
            draw();
            return;
        }
        if (mode === "route") {
            if (!routeStartId) {
                routeStartId = id;
                routePath = [];
                status.textContent =
                    `Start: ${id}. Select destination.`;
            } else {
                const start = routeStartId;
                routePath = shortestPath(
                    start,
                    id
                );
                status.textContent = routePath.length
                    ? `Route: ${routePath.join(" → ")}`
                    : "No connected route found.";
                routeStartId = null;
            }
            draw();
            return;
        }
        selectNode(id);
    }
    // ==========================================
    // 12. DRAW GRAPH
    // ==========================================
    function draw() {
        overlay.replaceChildren();
        const highlightedEdges = new Set();
        for (
            let i = 0;
            i < routePath.length - 1;
            i++
        ) {
            highlightedEdges.add(
                [routePath[i], routePath[i + 1]]
                    .sort()
                    .join("|")
            );
        }
        // DRAW CONNECTIONS
        edges.forEach(edge => {
            const a = nodeById(edge.from);
            const b = nodeById(edge.to);
            if (!a || !b) return;
            const edgeKey = [
                edge.from,
                edge.to
            ].sort().join("|");
            const isRoute =
                highlightedEdges.has(edgeKey);
            const line = createSvg("line", {
                x1: a.x,
                y1: a.y,
                x2: b.x,
                y2: b.y,
                stroke: isRoute
                    ? "#E63946"
                    : "#2474D2",
                "stroke-width": isRoute ? 5 : 2.5,
                "stroke-linecap": "round",
                opacity: 0.95,
                "pointer-events": "none"
            });
            overlay.append(line);
            // Invisible wider line for deleting edges.
            if (mode === "delete") {
                const hit = createSvg("line", {
                    x1: a.x,
                    y1: a.y,
                    x2: b.x,
                    y2: b.y,
                    stroke: "transparent",
                    "stroke-width": 14,
                    class: "edge-hit"
                });
                hit.addEventListener("click", event => {
                    event.stopPropagation();
                    deleteEdge(edge);
                });
                overlay.append(hit);
            }
        });
        // DRAW NODES
        nodes.forEach(node => {
            const colors = {
                corridor: "#2474D2",
                door: "#20A66A",
                stairs: "#8B5CF6",
                lift: "#E89A25"
            };
            const active =
                node.id === selectedId ||
                node.id === pendingId ||
                node.id === routeStartId;
            const circle = createSvg("circle", {
                cx: node.x,
                cy: node.y,
                r: active ? 7 : 5.5,
                fill: colors[node.type] || "#2474D2",
                stroke: active ? "#111" : "#fff",
                "stroke-width": active ? 2.5 : 1.5,
                class: "node"
            });
            // Node click
            circle.addEventListener("click", event => {
                event.stopPropagation();
                handleNodeClick(node.id);
            });
            // Drag node in Select/Edit mode
            circle.addEventListener("pointerdown", event => {
                if (mode !== "select") return;
                event.stopPropagation();
                event.preventDefault();
                const startX = event.clientX;
                const startY = event.clientY;
                let moved = false;
                circle.setPointerCapture(event.pointerId);
                function move(moveEvent) {
                    const point = toSvgPoint(
                        moveEvent.clientX,
                        moveEvent.clientY
                    );
                    if (!insideMap(point)) return;
                    if (
                        Math.hypot(
                            moveEvent.clientX - startX,
                            moveEvent.clientY - startY
                        ) > 3
                    ) {
                        moved = true;
                    }
                    if (!moved) return;
                    node.x = point.x;
                    node.y = point.y;
                    resetRoute();
                    // Update existing visual elements
                    // without rebuilding the dragged circle.
                    circle.setAttribute("cx", node.x);
                    circle.setAttribute("cy", node.y);
                    overlay.querySelectorAll(
                        "[data-node-label]"
                    ).forEach(label => {
                        if (
                            label.getAttribute(
                                "data-node-label"
                            ) === node.id
                        ) {
                            label.setAttribute(
                                "x",
                                node.x + 8
                            );
                            label.setAttribute(
                                "y",
                                node.y - 8
                            );
                        }
                    });
                    // Update connected line positions.
                    overlay.querySelectorAll(
                        "[data-edge-from]"
                    ).forEach(line => {
                        const from = line.getAttribute(
                            "data-edge-from"
                        );
                        const to = line.getAttribute(
                            "data-edge-to"
                        );
                        const a = nodeById(from);
                        const b = nodeById(to);
                        if (!a || !b) return;
                        line.setAttribute("x1", a.x);
                        line.setAttribute("y1", a.y);
                        line.setAttribute("x2", b.x);
                        line.setAttribute("y2", b.y);
                    });
                }
                function finish() {
                    circle.removeEventListener(
                        "pointermove",
                        move
                    );
                    circle.removeEventListener(
                        "pointerup",
                        finish
                    );
                    circle.removeEventListener(
                        "pointercancel",
                        finish
                    );
                    if (moved) {
                        // Prevent the click generated after drag
                        // from selecting a different object.
                        circle.addEventListener(
                            "click",
                            e => {
                                e.stopImmediatePropagation();
                            },
                            { once: true, capture: true }
                        );
                    }
                    selectNode(node.id);
                    status.textContent = moved
                        ? `Moved ${node.id}`
                        : `Selected ${node.id}`;
                }
                circle.addEventListener(
                    "pointermove",
                    move
                );
                circle.addEventListener(
                    "pointerup",
                    finish
                );
                circle.addEventListener(
                    "pointercancel",
                    finish
                );
            });
            overlay.append(circle);
            const label = createSvg("text", {
                x: node.x + 8,
                y: node.y - 8,
                fill: "#111",
                stroke: "#fff",
                "stroke-width": 2.5,
                "paint-order": "stroke",
                "font-size": 10,
                "font-weight": "bold",
                "pointer-events": "none",
                "data-node-label": node.id
            });
            label.textContent =
                node.label || node.id;
            overlay.append(label);
        });
        // Attach edge IDs for live dragging.
        overlay.querySelectorAll("line").forEach(line => {
            if (line.hasAttribute("data-edge-from")) return;
            const x1 = Number(line.getAttribute("x1"));
            const y1 = Number(line.getAttribute("y1"));
            const x2 = Number(line.getAttribute("x2"));
            const y2 = Number(line.getAttribute("y2"));
            const edge = edges.find(item => {
                const a = nodeById(item.from);
                const b = nodeById(item.to);
                return a && b &&
                    a.x === x1 && a.y === y1 &&
                    b.x === x2 && b.y === y2;
            });
            if (edge) {
                line.setAttribute(
                    "data-edge-from",
                    edge.from
                );
                line.setAttribute(
                    "data-edge-to",
                    edge.to
                );
            }
        });
        counts.textContent =
            `${nodes.length} nodes · ${edges.length} edges`;
    }
    // ==========================================
    // 13. ADD NODE BY CLICKING MAP
    // ==========================================
    viewport.addEventListener("click", event => {
        if (mode !== "add") return;
        if (
            event.target.closest?.(
                ".node, .edge-hit"
            )
        ) {
            return;
        }
        const point = toSvgPoint(
            event.clientX,
            event.clientY
        );
        if (!insideMap(point)) { status.textContent = "Click inside the SVG map area."; return; }
        addNode(point);
    });
    // ==========================================
    // 14. ZOOM
    // ==========================================
    function renderView() {
        offsetX = clamp(
            offsetX,
            viewport.clientWidth * (1 - scale),
            0
        );
        offsetY = clamp(
            offsetY,
            viewport.clientHeight * (1 - scale),
            0
        );
        content.style.transform =
            `translate(${offsetX}px, ${offsetY}px) scale(${scale})`;
        document.getElementById(
            "zoom-label"
        ).textContent =
            Math.round(scale * 100) + "%";
    }
    function zoom(factor, x, y) {
        const newScale = clamp(
            scale * factor,
            1,
            6
        );
        const ratio = newScale / scale;
        offsetX = x - (x - offsetX) * ratio;
        offsetY = y - (y - offsetY) * ratio;
        scale = newScale;
        renderView();
    }
    document.getElementById("zoom-in").onclick = () => {
        zoom(
            1.25,
            viewport.clientWidth / 2,
            viewport.clientHeight / 2
        );
    };
    document.getElementById("zoom-out").onclick = () => {
        zoom(
            0.8,
            viewport.clientWidth / 2,
            viewport.clientHeight / 2
        );
    };
    document.getElementById("zoom-reset").onclick = () => {
        scale = 1;
        offsetX = 0;
        offsetY = 0;
        renderView();
    };
    viewport.addEventListener("wheel", event => {
        event.preventDefault();
        const box = viewport.getBoundingClientRect();
        zoom(
            event.deltaY < 0 ? 1.12 : 1 / 1.12,
            event.clientX - box.left,
            event.clientY - box.top
        );
    }, { passive: false });
    // ==========================================
    // 15. EXPORT JSON
    // ==========================================
    document.getElementById("export-json")
        .addEventListener("click", () => {
            const graph = {
                version: 1,
                floor: 1,
                coordinate_system: "svg-viewbox",
                viewBox: [
                    bounds.x,
                    bounds.y,
                    bounds.width,
                    bounds.height
                ],
                nodes,
                edges
            };
            const blob = new Blob(
                [JSON.stringify(graph, null, 2)],
                { type: "application/json" }
            );
            const url = URL.createObjectURL(blob);
            const link = document.createElement("a");
            link.href = url;
            link.download =
                "fcnfls-floor-1-navigation.json";
            document.body.append(link);
            link.click();
            link.remove();
            setTimeout(() => {
                URL.revokeObjectURL(url);
            }, 1000);
            status.textContent =
                "Navigation JSON exported.";
        });
    // ==========================================
    // 16. IMPORT JSON
    // ==========================================
    function applyGraph(imported) {
            if (
                imported.floor !== 1 ||
                !Array.isArray(imported.nodes) ||
                !Array.isArray(imported.edges) ||
                !Array.isArray(imported.viewBox) ||
                imported.viewBox.length !== 4
            ) {
                throw new Error("Invalid navigation JSON.");
            }
            const expectedViewBox = [
                bounds.x,
                bounds.y,
                bounds.width,
                bounds.height
            ];
            if (imported.viewBox.some((value, index) =>
                !Number.isFinite(Number(value)) ||
                Math.abs(
                    Number(value) - expectedViewBox[index]
                ) > 0.01
            )) {
                throw new Error(
                    "Navigation JSON does not match SVG viewBox."
                );
            }
            const allowedTypes = new Set([
                "corridor",
                "door",
                "stairs",
                "lift"
            ]);
            const importedNodes = imported.nodes.map(node => ({
                id: String(node.id),
                x: Number(node.x),
                y: Number(node.y),
                type: String(node.type),
                label: String(node.label || ""),
                svg_id: node.svg_id || null
            }));
            const ids = new Set(
                importedNodes.map(node => node.id)
            );
            if (
                ids.size !== importedNodes.length ||
                importedNodes.some(node =>
                    !/^n\d+$/.test(node.id) ||
                    !Number.isFinite(node.x) ||
                    !Number.isFinite(node.y) ||
                    !insideMap(node) ||
                    !allowedTypes.has(node.type) ||
                    (
                        node.svg_id &&
                        !facilityInput.querySelector(
                            `option[value="${CSS.escape(node.svg_id)}"]`
                        )
                    )
                )
            ) {
                throw new Error(
                    "Invalid navigation nodes."
                );
            }
            const importedEdges = imported.edges.map(edge => ({
                from: String(edge.from),
                to: String(edge.to)
            }));
            if (importedEdges.some(edge =>
                !ids.has(edge.from) ||
                !ids.has(edge.to) ||
                edge.from === edge.to
            )) {
                throw new Error(
                    "Invalid navigation connections."
                );
            }
            nodes = importedNodes;
            edges = importedEdges;
            nextId = Math.max(
                0,
                ...nodes.map(node =>
                    Number(node.id.slice(1))
                )
            ) + 1;
            selectedId = null;
            pendingId = null;
            resetRoute();
            selectionInfo.textContent =
                "No node selected.";
            status.textContent =
                "Navigation graph loaded.";
            draw();
    }
    const saveButton = document.getElementById("save-graph");
    const endpoint = "../api/save-navigation.php";
    function graphData() {
        return {version: 1, floor: 1, coordinate_system: "svg-viewbox",
            viewBox: [bounds.x, bounds.y, bounds.width, bounds.height], nodes, edges};
    }
    async function loadSavedGraph() {
        try {
            const response = await fetch(endpoint, {cache: "no-store"});
            const result = await response.json();
            if (!response.ok) throw new Error(result.error || "Load failed");
            if (result.graph) applyGraph(result.graph);
            else status.textContent = "No saved graph yet. Add nodes and save.";
            saveButton.disabled = false;
        } catch (error) {
            status.textContent = "Load failed: " + error.message + ". Reload before saving.";
        }
    }
    saveButton.addEventListener("click", async () => {
        console.log("Data being saved:", graphData());
        if (!confirm("Save this graph to the server?")) return;
        saveButton.disabled = true;
        try {
            const response = await fetch(endpoint, {method: "POST", headers: {"Content-Type": "application/json", "X-Navigation-Token": <?= json_encode($_SESSION['navigation_token']) ?>}, body: JSON.stringify(graphData())});
            const result = await response.json();
            if (!response.ok) throw new Error(result.error || "Save failed");
            status.textContent = "Navigation graph saved to server.";
        } catch (error) { status.textContent = "Save failed: " + error.message; }
        finally { saveButton.disabled = false; }
    });
    const fileInput =
        document.getElementById("file-input");
    document.getElementById("import-json")
        .addEventListener("click", () => {
            fileInput.click();
        });
    fileInput.addEventListener("change", async () => {
        const file = fileInput.files[0];
        if (!file) return;
        try {
            const imported = JSON.parse(
                await file.text()
            );
            applyGraph(imported);
        } catch (error) {
            status.textContent =
                `Import failed: ${error.message}`;
        }
        fileInput.value = "";
    });
    // ==========================================
    // 18. INITIALIZE
    // ==========================================
    setMode("add");
    renderView();
    draw();
    viewport.style.pointerEvents = "none";
    loadSavedGraph().finally(() => { viewport.style.pointerEvents = ""; });
    console.log(
        "FCNFLS Navigation Editor initialized."
    );
})();
</script>
</body>
</html>
