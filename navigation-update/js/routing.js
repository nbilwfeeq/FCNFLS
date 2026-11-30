function findRoute(startId, destinationId, navigationData) {

    const graph = {};

    // Step 1: Register all nodes
    navigationData.nodes.forEach(node => {
        graph[node.id] = [];
    });

    if (!graph[startId] || !graph[destinationId]) {
        return [];
    }

    // Step 2: Register connections in both directions
    navigationData.edges.forEach(edge => {

        if (graph[edge.from] && graph[edge.to]) {

            graph[edge.from].push(edge.to);
            graph[edge.to].push(edge.from);

        }

    });

    // Step 3: Start searching
    const queue = [[startId]];

    const visited = new Set([startId]);

    // Step 4: Explore connected nodes
    while (queue.length > 0) {

        const path = queue.shift();

        const currentId = path[path.length - 1];

        // Destination found
        if (currentId === destinationId) {
            return path;
        }

        const neighbors = graph[currentId];

        for (const neighbor of neighbors) {

            if (!visited.has(neighbor)) {

                visited.add(neighbor);

                queue.push([...path, neighbor]);

            }

        }

    }

    // No connected route found
    return [];
}
// ==========================================
// DIJKSTRA SHORTEST PATH ALGORITHM
// ==========================================

function findRoute(startId, destinationId, navigationData) {

    const graph = {};
    const distances = {};
    const previous = {};
    const unvisited = new Set();
    const nodeMap = {};

    // Register all nodes
    navigationData.nodes.forEach(node => {

        nodeMap[node.id] = node;

        graph[node.id] = [];

        distances[node.id] = Infinity;

        previous[node.id] = null;

        unvisited.add(node.id);

    });

    // Validate start and destination
    if (!nodeMap[startId] || !nodeMap[destinationId]) {
        return [];
    }

    // Register connections and calculate distances
    navigationData.edges.forEach(edge => {

        const fromNode = nodeMap[edge.from];
        const toNode = nodeMap[edge.to];

        if (!fromNode || !toNode) return;

        // Calculate distance using SVG coordinates
        const weight = Math.hypot(
            toNode.x - fromNode.x,
            toNode.y - fromNode.y
        );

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

    // Starting location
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

        // No reachable node
        if (currentId === null) break;

        // Destination reached
        if (currentId === destinationId) break;

        unvisited.delete(currentId);

        // Check neighboring nodes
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

    // Check whether destination is reachable
    if (distances[destinationId] === Infinity) {
        return [];
    }

    // Reconstruct shortest route
    const route = [];

    let currentId = destinationId;

    while (currentId !== null) {

        route.unshift(currentId);

        currentId = previous[currentId];

    }

    console.log("Dijkstra route:", route);

    console.log(
        "Total route distance:",
        distances[destinationId],
        "SVG units"
    );

    return route;

}