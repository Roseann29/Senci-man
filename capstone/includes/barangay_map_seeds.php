<?php
/**
 * Default map pins per barangay (Candoni, Negros Occidental).
 * Spread around the poblacion area — not OSM “barangay hall” POIs.
 * Keys match barangays.code (BC-001 … BC-009). Adjust via DB columns map_lat/map_lng when needed.
 */
return [
    'BC-001' => [9.81500, 122.63000], // Banga (estimated)
    'BC-002' => [9.82580, 122.60880], // Haba
    'BC-003' => [9.83120, 122.64500], // Poblacion East
    'BC-004' => [9.82850, 122.63900], // Poblacion West (estimated)
    'BC-005' => [9.84000, 122.62000], // Gatusloa (estimated)
    'BC-006' => [9.83500, 122.65500], // Payuan (estimated)
    'BC-007' => [9.85050, 122.62040], // Cabia-an
    'BC-008' => [9.83970, 122.67790], // Caningay
    'BC-009' => [9.78760, 122.69110], // Agboy
];
