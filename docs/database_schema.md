# Database Schema Documentation

## Overview
This document describes the database schema for the Bottled Water Control System.

## Tables

### water_sources
Contains information about water sources.

| Column | Type | Description |
|--------|------|-------------|
| id | INT (PK) | Unique identifier |
| name | VARCHAR(255) | Name of the water source |
| address | TEXT | Address of the water source |
| sanitary_conclusion_number | VARCHAR(100) | Number of sanitary conclusion |
| sanitary_conclusion_valid_until | DATE | Expiration date of sanitary conclusion |

### raw_water_tests
Contains information about raw water tests.

| Column | Type | Description |
|--------|------|-------------|
| id | INT (PK) | Unique identifier |
| source_id | INT (FK) | Reference to water_sources |
| sampled_at | DATETIME | Date and time when sample was taken |
| is_approved_for_treatment | BOOLEAN | Whether sample is approved for treatment |

### water_treatments
Contains information about water treatment processes.

| Column | Type | Description |
|--------|------|-------------|
| id | INT (PK) | Unique identifier |
| raw_test_id | INT (FK) | Reference to raw_water_tests |
| started_at | DATETIME | Date and time when treatment started |
| completed_at | DATETIME | Date and time when treatment completed |

### treated_water_tests
Contains information about treated water tests.

| Column | Type | Description |
|--------|------|-------------|
| id | INT (PK) | Unique identifier |
| treatment_id | INT (FK) | Reference to water_treatments |
| tested_at | DATETIME | Date and time when test was performed |
| is_compliant | BOOLEAN | Whether treated water complies with standards |

### water_brands
Contains information about water brands.

| Column | Type | Description |
|--------|------|-------------|
| id | INT (PK) | Unique identifier |
| name | VARCHAR(255) | Brand name |

### bottle_types
Contains information about bottle types.

| Column | Type | Description |
|--------|------|-------------|
| id | INT (PK) | Unique identifier |
| volume_l | DECIMAL(4,2) | Volume in liters |
| material | VARCHAR(50) | Material (e.g., PET) |

### batches
Contains information about water batches.

| Column | Type | Description |
|--------|------|-------------|
| id | INT (PK) | Unique identifier |
| batch_number | VARCHAR(100) | Batch number |
| treated_test_id | INT (FK) | Reference to treated_water_tests |
| brand_id | INT (FK) | Reference to water_brands |
| bottle_type_id | INT (FK) | Reference to bottle_types |
| bottling_datetime | DATETIME | Date and time of bottling |
| total_bottles | INT | Total number of bottles |
| status | VARCHAR(50) | Current status of the batch |

### clients
Contains information about clients.

| Column | Type | Description |
|--------|------|-------------|
| id | INT (PK) | Unique identifier |
| name | VARCHAR(255) | Client name |
| address | TEXT | Client address |

### shipments
Contains information about shipments.

| Column | Type | Description |
|--------|------|-------------|
| id | INT (PK) | Unique identifier |
| batch_id | INT (FK) | Reference to batches |
| client_id | INT (FK) | Reference to clients |
| shipment_date | DATE | Date of shipment |
| bottles_shipped | INT | Number of bottles shipped |
| waybill_number | VARCHAR(100) | Waybill number |

## Relationships

- `raw_water_tests.source_id` → `water_sources.id`
- `water_treatments.raw_test_id` → `raw_water_tests.id`
- `treated_water_tests.treatment_id` → `water_treatments.id`
- `batches.treated_test_id` → `treated_water_tests.id`
- `batches.brand_id` → `water_brands.id`
- `batches.bottle_type_id` → `bottle_types.id`
- `shipments.batch_id` → `batches.id`
- `shipments.client_id` → `clients.id`