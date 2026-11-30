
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

    // ==========================================
    // CONNECT MATCHING LIFTS
    // ==========================================

    const lifts = nodes.filter(node =>
        node.type === "lift" &&
        node.label?.trim()
    );

    for (let i = 0; i < lifts.length; i++) {

        for (let j = i + 1; j < lifts.length; j++) {

            const liftA = lifts[i];
            const liftB = lifts[j];

            const sameLabel =
                liftA.label.trim().toUpperCase() ===
                liftB.label.trim().toUpperCase();

            const differentFloor =
                liftA.floor !== liftB.floor;

            if (sameLabel && differentFloor) {

                edges.push({
                    from: liftA.id,
                    to: liftB.id,
                    type: "lift",
                    weight: 100 * Math.abs(
                        liftA.floor - liftB.floor
                    )
                });

                console.log(
                    "Lift connected:",
                    liftA.id,
                    liftB.id
                );

            }

        }

    }

    return {
        nodes,
        edges
    };

}


// ==========================================
// 2. DIJKSTRA SHORTEST PATH
// ==========================================

function findRoute(startId, destinationId, navigationData) {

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

        const fromNode = nodeMap[edge.from];
        const toNode = nodeMap[edge.to];

        if (!fromNode || !toNode) return;

        let weight;

        // Use custom weight for lift connections
        if (edge.type === "lift") {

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
