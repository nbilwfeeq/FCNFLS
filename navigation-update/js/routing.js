
/* ==========================================
   FCNFLS - MULTI-FLOOR NAVIGATION
   ========================================== */

// ==========================================
// 1. COMBINE FLOOR GRAPHS
// ==========================================

function combineFloorGraphs(floorGraphs) {

    const nodes = [];
    const edges = [];

    floorGraphs.forEach(graph => {

        const floor = graph.floor;

        // Register nodes with unique IDs
        graph.nodes.forEach(node => {

            nodes.push({
                ...node,
                originalId: node.id,
                id: `F${floor}_${node.id}`,
                floor: floor
            });

        });

        // Register existing floor connections
        graph.edges.forEach(edge => {

            edges.push({
                ...edge,
                from: `F${floor}_${edge.from}`,
                to: `F${floor}_${edge.to}`,
                type: "walking"
            });

        });

    });

    // Connect matching physical stairs and lifts across floors.
    const connectorKey = node => String(node.label || "")
        .trim().toLowerCase()
        .replace(/\s*[-–—]?\s*level\s*\d+\s*$/i, "")
        .trim().replace(/\s+/g, " ");

    const connectors = nodes.filter(node =>
        ["stairs", "lift"].includes(node.type) && connectorKey(node)
    );

    for (let i = 0; i < connectors.length; i++) {
        for (let j = i + 1; j < connectors.length; j++) {
            const a = connectors[i];
            const b = connectors[j];
            const gap = Math.abs(a.floor - b.floor);
            if (!gap || a.type !== b.type || connectorKey(a) !== connectorKey(b)) continue;
            if (a.type === "stairs" && gap !== 1) continue;
            // Do not connect ambiguous duplicate connector names on a floor.
            if ([a, b].some(n => connectors.filter(c =>
                c.floor === n.floor && c.type === n.type && connectorKey(c) === connectorKey(n)
            ).length !== 1)) continue;
            edges.push({ from: a.id, to: b.id, type: a.type, weight: 100 * gap });
        }
    }
    console.log("FCNFLS cross-floor edges:", edges.filter(e => e.type === "stairs" || e.type === "lift").length);

    return {
        nodes,
        edges
    };

}


// ==========================================
// 2. DIJKSTRA SHORTEST PATH
// ==========================================

function findRoute(startId, destinationId, navigationData, preference = "shortest") {

    const graph = {};
    const distances = {};
    const previous = {};
    const unvisited = new Set();
    const nodeMap = {};

    // Register nodes
    navigationData.nodes.forEach(node => {

        nodeMap[node.id] = node;
        graph[node.id] = [];
        distances[node.id] = Infinity;
        previous[node.id] = null;
        unvisited.add(node.id);

    });

    // Validate locations
    if (!nodeMap[startId] || !nodeMap[destinationId]) {
        return [];
    }

    // Register connections
    navigationData.edges.forEach(edge => {
        if (preference === "lift" && edge.type === "stairs") return;
        if (preference === "stairs" && edge.type === "lift") return;

        const fromNode = nodeMap[edge.from];
        const toNode = nodeMap[edge.to];

        if (!fromNode || !toNode) return;

        let weight;

        // Use custom weight for vertical connections
        if (edge.type === "lift" || edge.type === "stairs") {

            weight = edge.weight ?? 100;

        } else {

            // Normal walking distance
            weight = Math.hypot(
                toNode.x - fromNode.x,
                toNode.y - fromNode.y
            );

        }

        // Two-way connection
        graph[edge.from].push({
            node: edge.to,
            weight: weight
        });

        graph[edge.to].push({
            node: edge.from,
            weight: weight
        });

    });

    distances[startId] = 0;

    while (unvisited.size > 0) {

        let currentId = null;
        let shortestDistance = Infinity;

        // Find nearest unvisited node
        for (const id of unvisited) {

            if (distances[id] < shortestDistance) {

                shortestDistance = distances[id];
                currentId = id;

            }

        }

        if (currentId === null) break;

        if (currentId === destinationId) break;

        unvisited.delete(currentId);

        // Explore neighbors
        for (const neighbor of graph[currentId]) {

            if (!unvisited.has(neighbor.node)) {
                continue;
            }

            const newDistance =
                distances[currentId] + neighbor.weight;

            if (newDistance < distances[neighbor.node]) {

                distances[neighbor.node] = newDistance;
                previous[neighbor.node] = currentId;

            }

        }

    }

    // No available route
    if (distances[destinationId] === Infinity) {
        return [];
    }

    // Reconstruct route
    const route = [];

    let currentId = destinationId;

    while (currentId !== null) {

        route.unshift(currentId);
        currentId = previous[currentId];

    }

    console.log("Dijkstra route:", route);

    console.log(
        "Total route cost:",
        distances[destinationId]
    );

    return route;

}


// ==========================================
// 3. SEPARATE ROUTE INTO FLOOR SEGMENTS
// ==========================================

function splitRouteByFloor(route, navigationData) {

    const segments = [];

    const nodeMap = new Map(
        navigationData.nodes.map(node => [
            node.id,
            node
        ])
    );

    let currentSegment = null;

    route.forEach(nodeId => {

        const node = nodeMap.get(nodeId);

        if (!node) return;

        if (
            !currentSegment ||
            currentSegment.floor !== node.floor
        ) {

            currentSegment = {
                floor: node.floor,
                nodes: []
            };

            segments.push(currentSegment);

        }

        currentSegment.nodes.push(node);

    });

    return segments;

}
