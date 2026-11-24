
(() => {
  "use strict";

  // ==========================================
  // 1. ELEMENTS AND DATA
  // ==========================================

  const viewport = document.getElementById("map-viewport");
  const content = document.getElementById("map-content");
  const svg = content?.querySelector("svg");

  const status = document.getElementById("map-status");
  const zoomLabel = document.getElementById("zoom-label");

  const title = document.getElementById("detail-title");
  const description = document.getElementById("detail-description");
  const meta = document.getElementById("detail-meta");

  const config = window.FCNFLS_LEVEL1 || {};
  const facilities = config.facilities || {};

  if (!viewport || !content || !svg) {
    console.error("FCNFLS: Map elements missing.");
    return;
  }

  // ==========================================
  // 2. STANDARDIZED SVG IDs
  // ==========================================

  const rooms = [];
  const unavailableRooms = [];
  const amenities = [];

  const objectMap = new Map();

  for (let id = 5; id <= 27; id++) {
    const key = `room-${id}`;
    const element = svg.querySelector(`#${key}`);

    if (!element) {
      console.warn("Missing room:", key);
      continue;
    }

    const object = {
      key,
      type: "room",
      facilityId: id,
      element
    };

    rooms.push(object);
    objectMap.set(key, object);
  }

  for (let id = 1; id <= 14; id++) {
    const key = `unavailable-${id}`;
    const element = svg.querySelector(`#${key}`);

    if (!element) {
      console.warn("Missing unavailable room:", key);
      continue;
    }

    const object = {
      key,
      type: "unavailable",
      element
    };

    unavailableRooms.push(object);
    objectMap.set(key, object);
  }

  const amenityConfig = [
    { type: "lift", count: 1 },
    { type: "restroom", count: 10 },
    { type: "stairs", count: 14 }
  ];

  amenityConfig.forEach(config => {
    for (let id = 1; id <= config.count; id++) {
      const key = `${config.type}-${id}`;
      const element = svg.querySelector(`#${key}`);

      if (!element) {
        console.warn("Missing amenity:", key);
        continue;
      }

      const object = {
        key,
        type: config.type,
        element
      };

      amenities.push(object);
      objectMap.set(key, object);
    }
  });

  const allRooms = [...rooms, ...unavailableRooms];

  // ==========================================
  // 3. POINTER SETTINGS
  // ==========================================

  allRooms.forEach(object => {
    object.element.style.cursor = "pointer";
    object.element.style.pointerEvents = "visibleFill";
  });

  amenities.forEach(object => {
    object.element.style.cursor = "pointer";

    object.element.querySelectorAll("*").forEach(child => {
      child.style.cursor = "pointer";
    });
  });

  svg.querySelectorAll("text,tspan").forEach(element => {
    element.style.pointerEvents = "none";
  });

  // ==========================================
  // 4. SVG HIT TESTING
  // ==========================================

  function getLocalPoint(element, clientX, clientY) {
    const matrix = element.getScreenCTM();

    if (!matrix) return null;

    const point = svg.createSVGPoint();

    point.x = clientX;
    point.y = clientY;

    return point.matrixTransform(matrix.inverse());
  }

  function containsPoint(element, clientX, clientY) {
    try {
      const point = getLocalPoint(
        element,
        clientX,
        clientY
      );

      if (!point) return false;

      if (typeof element.isPointInFill === "function") {
        return element.isPointInFill(point);
      }

      return false;
    } catch (error) {
      return false;
    }
  }

  function findRoomAt(clientX, clientY) {
    const matches = [];

    for (const object of allRooms) {
      if (containsPoint(
        object.element,
        clientX,
        clientY
      )) {
        matches.push(object);
      }
    }

    if (!matches.length) return null;

    // Prefer the topmost room if SVG shapes overlap.
    const ordered = [...svg.querySelectorAll(
      '[id^="room-"],[id^="unavailable-"]'
    )];

    matches.sort((a, b) =>
      ordered.indexOf(b.element) -
      ordered.indexOf(a.element)
    );

    return matches[0];
  }

  function findAmenityFromTarget(target) {
    if (!(target instanceof Element)) return null;

    let node = target;

    while (node && node !== svg) {
      if (node.id && objectMap.has(node.id)) {
        const object = objectMap.get(node.id);

        if (
          object.type === "lift" ||
          object.type === "restroom" ||
          object.type === "stairs"
        ) {
          return object;
        }
      }

      node = node.parentElement;
    }

    return null;
  }

  // ==========================================
  // 5. HIGHLIGHT
  // ==========================================

  let selectedElement = null;
  let selectedClass = null;

  function clearHighlight() {
    if (!selectedElement) return;

    selectedElement.classList.remove(selectedClass);

    selectedElement = null;
    selectedClass = null;
  }

  function getAmenityOutline(group) {
    const shapes = [
      ...group.querySelectorAll(
        "path,rect,polygon,circle,ellipse"
      )
    ];

    let largest = null;
    let largestArea = -1;

    for (const shape of shapes) {
      try {
        const box = shape.getBBox();
        const area = box.width * box.height;

        if (area > largestArea) {
          largest = shape;
          largestArea = area;
        }
      } catch (error) { }
    }

    return largest;
  }

  function highlight(object) {
    clearHighlight();

    if (
      object.type === "room" ||
      object.type === "unavailable"
    ) {
      selectedElement = object.element;
      selectedClass = "selected-room";
    } else {
      selectedElement =
        getAmenityOutline(object.element);

      selectedClass = "selected-amenity";
    }

    if (selectedElement) {
      selectedElement.classList.add(selectedClass);
    }
  }

  // ==========================================
  // 6. DETAILS PANEL
  // ==========================================

  function addMeta(label, value) {
    const dt = document.createElement("dt");
    const dd = document.createElement("dd");

    dt.textContent = label;

    dd.textContent =
      value === null ||
        value === undefined ||
        value === ""
        ? "—"
        : String(value);

    meta.append(dt, dd);
  }

  function showDetails(object) {
    meta.replaceChildren();

    if (object.type === "unavailable") {
      title.textContent = "Unavailable Room";

      description.textContent =
        "This room is currently unavailable or not in use.";

      addMeta("Status", "Unavailable");
      addMeta("Floor", "Level 1");
      addMeta("SVG ID", object.key);

      return;
    }

    if (object.type !== "room") {
      const names = {
        lift: "Lift",
        restroom: "Restroom",
        stairs: "Stairs"
      };

      const name = names[object.type] || "Facility";

      title.textContent = name;

      description.textContent =
        `${name} facility on Level 1.`;

      addMeta("Type", name);
      addMeta("Floor", "Level 1");
      addMeta("SVG ID", object.key);

      return;
    }

    const facility =
      facilities[String(object.facilityId)];

    if (!facility) {
      title.textContent = "Facility Not Found";

      description.textContent =
        "SVG room detected, but no matching " +
        "facility record was returned from MySQL.";

      addMeta("Facility ID", object.facilityId);
      addMeta("SVG ID", object.key);

      return;
    }

    title.textContent =
      facility.facility_name || "Room";

    description.textContent =
      facility.facility_name_ms ||
      "Facility information loaded from MySQL.";

    addMeta("Facility ID", facility.facility_id);
    addMeta("Block", facility.block_code);
    addMeta("Room No.", facility.map_room_number);
    addMeta("Floor", facility.floor_no);
    addMeta("Type", facility.facility_type);
    addMeta("Capacity", facility.capacity);
    addMeta("SVG ID", object.key);
  }

  function selectObject(object) {
    highlight(object);
    showDetails(object);

    status.textContent = `Selected ${object.key}`;

    console.log("FCNFLS selected:", {
      svgId: object.key,
      type: object.type,
      facilityId: object.facilityId || null
    });
  }

  // ==========================================
  // 7. CLICK INTERACTION
  // ==========================================

  viewport.addEventListener("click", event => {
    // Amenities are detected by their SVG groups.
    const amenity = findAmenityFromTarget(
      event.target
    );

    if (amenity) {
      selectObject(amenity);
      return;
    }

    // Rooms are detected using actual geometry.
    const room = findRoomAt(
      event.clientX,
      event.clientY
    );

    if (room) {
      selectObject(room);
      return;
    }

    status.textContent = "No room at this point";

    console.log("FCNFLS: Empty map area clicked.");
  });

  // ==========================================
  // 8. ZOOM
  // ==========================================

  let scale = 1;
  let offsetX = 0;
  let offsetY = 0;

  function clamp(value, min, max) {
    return Math.min(max, Math.max(min, value));
  }

  function render() {
    const minX = viewport.clientWidth * (1 - scale);
    const minY = viewport.clientHeight * (1 - scale);

    offsetX = clamp(offsetX, minX, 0);
    offsetY = clamp(offsetY, minY, 0);

    content.style.transform =
      `translate(${offsetX}px, ${offsetY}px) scale(${scale})`;

    zoomLabel.textContent =
      Math.round(scale * 100) + "%";
  }

  function zoom(factor, centerX, centerY) {
    const nextScale = clamp(scale * factor, 1, 5);
    const ratio = nextScale / scale;

    offsetX =
      centerX - (centerX - offsetX) * ratio;

    offsetY =
      centerY - (centerY - offsetY) * ratio;

    scale = nextScale;

    render();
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

  document.getElementById("reset-map").onclick = () => {
    scale = 1;
    offsetX = 0;
    offsetY = 0;
    render();
  };

  viewport.addEventListener("wheel", event => {
    event.preventDefault();

    const bounds = viewport.getBoundingClientRect();

    zoom(
      event.deltaY < 0 ? 1.12 : 1 / 1.12,
      event.clientX - bounds.left,
      event.clientY - bounds.top
    );
  }, { passive: false });

  // Selection mode: arrow cursor, no mouse drag.
  viewport.style.cursor = "default";

  window.addEventListener("resize", render);

  // ==========================================
  // 9. INITIALIZATION
  // ==========================================

  const expected = {
    rooms: 23,
    unavailable: 14,
    amenities: 25
  };

  const valid =
    rooms.length === expected.rooms &&
    unavailableRooms.length === expected.unavailable &&
    amenities.length === expected.amenities;

  status.textContent =
    `${rooms.length} active rooms · ` +
    `${unavailableRooms.length} unavailable · ` +
    `${amenities.length} amenities · ` +
    `${Object.keys(facilities).length} DB records` +
    (valid ? " · SVG ready" : " · Check SVG IDs");

  console.log("FCNFLS Level 1 initialized:", {
    activeRooms: rooms.length,
    unavailableRooms: unavailableRooms.length,
    amenities: amenities.length,
    databaseRecords: Object.keys(facilities).length,
    svgValid: valid
  });

  render();
})();
