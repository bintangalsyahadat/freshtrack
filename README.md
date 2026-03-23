# FreshTrack API

**FreshTrack** is an IoT-integrated backend API built with Laravel 12 and MySQL/SQLite to help track, manage, and predict the freshness and shelf-life of food products or other perishables. 

The system collects continuous telemetry data (temperature and humidity) from smart devices, monitors production batches, and integrates with external AI/Machine Learning services to calibrate mathematical weights and bias. This allows real-time predictions of product freshness based on changing environmental conditions.

---

## 🚀 Key Features

- **Robust Authentication**: Powered by Laravel Sanctum for API token management (`Register`, `Login`, `Logout`).
- **Product Management**: Store and manage products, packaging types (vacuum, plastic), and AI calibration weights (`weight_temp`, `weight_humidity`, `bias`).
- **Device Management**: Register and manage IoT devices by unique `device_token` with monitoring capabilities (`online`/`offline`).
- **Device Telemetry Logs**: High-frequency endpoint for IoT sensors to push real-time `temperature` and `humidity` data, associated with specific devices.
- **Batch Tracking**: Record batches deployed in the field. Predict and record estimated expiry.
- **Automated AI Calibration**:
  1. *Mark Unfit*: Allows actors/users to mark a calibration batch as "unfit" (spoiled). The system automatically tracks the exact shelf life (in hours) and aggregates the average temperature and humidity the batch endured utilizing `DeviceLogs`.
  2. *Calibration Training*: If a product has enough unfit experiment data (min. 5), the system will automatically hit the `FreshTrack AI Service` to retrieve newly trained precision weights (`bias`, `weight_temperature`, `weight_humidity`) optimizing predictive accuracy for future batches of that product.

---

## 🛠 Tech Stack

- **Framework**: Laravel 12 (PHP)
- **Database**: SQLite (Local Dev) / MySQL
- **Authentication**: Laravel Sanctum
- **HTTP Client**: Built-in Guzzle wrapper (`Illuminate\Support\Facades\Http`) for AI microservice communication.

---

## 📦 Installation & Setup

1. **Clone the repository:**
   ```bash
   git clone <repository-url>
   cd freshtrack
   ```

2. **Install dependencies:**
   ```bash
   composer install
   ```

3. **Environment Setup:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   *Ensure you update your `.env` file with the correct database credentials if using MySQL, or touch a `database.sqlite` file if using SQLite.*

4. **Run Migrations:**
   Run the database schema setup:
   ```bash
   php artisan migrate
   ```

5. **Start the local server:**
   ```bash
   php artisan serve
   ```
   The API will be available at `http://localhost:8000`.

---

## 📡 API Endpoints Overview

All routes (except register/login) require an `Authorization: Bearer <token>` header provided by Sanctum.

### Authentication
- `POST /api/register`
- `POST /api/login`
- `POST /api/logout`
- `GET /api/user`

### Products
- `GET, POST, GET, PUT, DELETE /api/products` (Standard CRUD)
- `POST /api/products/{id}/calibrate` -> Hits external AI service to recalibrate `weight_temp`, `weight_humidity`, and `bias`.

### Devices & Logs
- `GET, POST, GET, PUT, DELETE /api/devices` (Standard CRUD)
- `GET, POST /api/device-logs` (Standard CR)
- `GET /api/devices/{deviceId}/logs` -> Fetch all logs belonging to a specific device.

### Batches
- `GET, POST, GET, PUT, DELETE /api/batches` (Standard CRUD with auto-generated `batch_code`)
- `PUT /api/batches/{id}/mark-unfit` -> Updates batch status to `unfit` and generates `experiments` data based on `device_log` averages.

### Experiments
- `GET, POST /api/experiments` (Standard CR) -> Primarily stores analytical training rows used internally.

---

## 🔗 Related Projects

This backend API works in tandem with the FreshTrack AI service for mathematical calibration and predictive modeling.
- **[FreshTrack AI (Machine Learning Model)](https://github.com/bintangalsyahadat/freshtrack-ai)**: API service that receives unfit batch data to train and return updated weight metrics for shelf-life prediction.

---

## 📝 License

This project is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
