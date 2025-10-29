# YoPrint Laravel CSV Upload Application

This Laravel application allows users to upload CSV files, process them in the background using Horizon, and track upload history with real-time status updates.

## Features

- ✅ CSV file upload with validation
- ✅ Background processing using Laravel Horizon
- ✅ Idempotent uploads (prevents duplicate processing)
- ✅ UPSERT functionality (updates existing records based on UNIQUE_KEY)
- ✅ Real-time status updates via polling
- ✅ Clean UI with upload history
- ✅ API Resources (Transformers) for clean API responses
- ✅ UTF-8 character cleaning

## Quick Start with Docker

The easiest way to get started is using Docker:

```bash
./start.sh
```

This script will:
1. Check for Docker and Docker Compose
2. Create necessary directories
3. Configure environment variables
4. Build and start all Docker containers (PHP, MySQL, Redis, Horizon)
5. Install dependencies
6. Run database migrations
7. Start Horizon for queue processing

## Manual Setup (Without Docker)

### Requirements

- PHP 7.3 or higher
- Composer
- Redis (for queue processing)
- SQLite (default database) or MySQL

### Installation

1. **Install dependencies:**
   ```bash
   composer install
   ```

2. **Configure environment:**
   The `.env` file is already configured for SQLite. If you need to use MySQL/Redis:
   ```bash
   # Update .env:
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_DATABASE=yoprint
   DB_USERNAME=root
   DB_PASSWORD=your_password
   QUEUE_CONNECTION=redis
   REDIS_HOST=127.0.0.1
   REDIS_PORT=6379
   ```

3. **Run migrations:**
   ```bash
   php artisan migrate
   ```

4. **Publish Horizon assets:**
   ```bash
   php artisan horizon:install
   ```

5. **Generate application key (if needed):**
   ```bash
   php artisan key:generate
   ```

## Running the Application

### With Docker

After running `./start.sh`, the application will be available at:
- Web UI: http://localhost:8000
- Horizon Dashboard: http://localhost:8000/horizon
- MySQL: localhost:3306
- Redis: localhost:6379

Useful Docker commands:
```bash
# View logs
docker-compose logs -f

# Stop services
docker-compose down

# Restart services
docker-compose restart

# Run artisan commands
docker-compose exec app php artisan [command]
```

### Without Docker

1. **Start the Laravel development server:**
   ```bash
   php artisan serve
   ```

2. **Start Horizon (in a separate terminal):**
   ```bash
   php artisan horizon
   ```

3. **Access the application:**
   - Web UI: http://localhost:8000
   - Horizon Dashboard: http://localhost:8000/horizon
   - API Endpoints: http://localhost:8000/api/file-uploads

## CSV Format

The CSV file should contain the following columns:
- `UNIQUE_KEY` - Unique identifier for each product (used for UPSERT)
- `PRODUCT_TITLE` - Product title
- `PRODUCT_DESCRIPTION` - Product description
- `STYLE#` - Style number
- `SANMAR_MAINFRAME_COLOR` - Color code
- `SIZE` - Product size
- `COLOR_NAME` - Color name
- `PIECE_PRICE` - Price per piece

## API Endpoints

- `GET /api/file-uploads` - List all file uploads
- `POST /api/file-uploads` - Upload a new CSV file
- `GET /api/file-uploads/{id}` - Get specific file upload details

## Features Implementation

### Idempotency
Files are hashed using SHA-256. If the same file is uploaded again, it returns the existing upload record without processing.

### UPSERT
Products are identified by `UNIQUE_KEY`. If a product with the same key exists, it's updated; otherwise, a new record is created.

### Background Processing
CSV processing runs in the background using Laravel Horizon. The UI polls for status updates every 2 seconds while files are processing.

### UTF-8 Cleaning
All text fields are cleaned to ensure UTF-8 encoding and remove invalid characters.

## Testing with Provided Files

You can test with the provided CSV files:
- `yoprint_test_import.csv` - Initial import file
- `yoprint_test_updated.csv` - Updated file (for UPSERT testing)

## Notes

- The application automatically handles the STYLE# column (with or without #)
- Progress processing happens every 100 rows for performance
- Failed uploads include error messages for debugging
- Upload history shows real-time progress bars
