#!/bin/bash

set -e

echo "🚀 Starting YoPrint Laravel Application Setup..."

# Colors for output
GREEN='\033[0;32m'
BLUE='\033[0;34m'
YELLOW='\033[1;33m'
RED='\033[0;31m'
NC='\033[0m' # No Color

# Check if Docker is installed
if ! command -v docker &> /dev/null; then
    echo -e "${RED}❌ Docker is not installed.${NC}"
    echo "Please install Docker from: https://docs.docker.com/get-docker/"
    exit 1
fi

# Check if Docker Compose is installed
if ! command -v docker-compose &> /dev/null; then
    echo -e "${RED}❌ Docker Compose is not installed.${NC}"
    echo "Please install Docker Compose from: https://docs.docker.com/compose/install/"
    exit 1
fi

echo -e "${GREEN}✅ Docker and Docker Compose are installed${NC}"

# Create necessary directories
echo -e "${BLUE}📁 Creating necessary directories...${NC}"
mkdir -p docker/php
mkdir -p storage/app/uploads
mkdir -p storage/framework/cache
mkdir -p storage/framework/sessions
mkdir -p storage/framework/views
mkdir -p storage/logs

# Create PHP configuration file
echo -e "${BLUE}⚙️  Creating PHP configuration...${NC}"
cat > docker/php/local.ini << 'EOF'
upload_max_filesize=40M
post_max_size=40M
memory_limit=256M
max_execution_time=300
EOF

# Check if .env exists, if not copy from .env.example
if [ ! -f .env ]; then
    echo -e "${YELLOW}⚠️  .env file not found. Creating from .env.example...${NC}"
    if [ -f .env.example ]; then
        cp .env.example .env
    else
        echo -e "${RED}❌ .env.example not found${NC}"
        exit 1
    fi
fi

# Update .env for Docker/MySQL/Redis
echo -e "${BLUE}⚙️  Updating .env configuration for Docker...${NC}"
sed -i.bak 's/^DB_CONNECTION=.*/DB_CONNECTION=mysql/' .env
sed -i.bak 's/^DB_HOST=.*/DB_HOST=db/' .env
sed -i.bak 's/^DB_PORT=.*/DB_PORT=3306/' .env
sed -i.bak 's/^DB_DATABASE=.*/DB_DATABASE=yoprint/' .env
sed -i.bak 's/^DB_USERNAME=.*/DB_USERNAME=yoprint_user/' .env
sed -i.bak 's/^DB_PASSWORD=.*/DB_PASSWORD=yoprint_password/' .env
sed -i.bak 's/^QUEUE_CONNECTION=.*/QUEUE_CONNECTION=redis/' .env
sed -i.bak 's/^REDIS_HOST=.*/REDIS_HOST=redis/' .env
sed -i.bak 's/^REDIS_PORT=.*/REDIS_PORT=6379/' .env

# Remove backup file
rm -f .env.bak

echo -e "${GREEN}✅ Configuration updated${NC}"

# Build and start Docker containers
echo -e "${BLUE}🐳 Building Docker containers...${NC}"
docker-compose build

echo -e "${BLUE}🚀 Starting Docker containers...${NC}"
docker-compose up -d

# Wait for MySQL to be ready
echo -e "${YELLOW}⏳ Waiting for MySQL to be ready...${NC}"
until docker-compose exec -T db mysqladmin ping -h localhost --silent; do
    echo -e "${YELLOW}   Waiting for MySQL...${NC}"
    sleep 2
done
echo -e "${GREEN}✅ MySQL is ready${NC}"

# Wait for Redis to be ready
echo -e "${YELLOW}⏳ Waiting for Redis to be ready...${NC}"
until docker-compose exec -T redis redis-cli ping | grep -q PONG; do
    echo -e "${YELLOW}   Waiting for Redis...${NC}"
    sleep 2
done
echo -e "${GREEN}✅ Redis is ready${NC}"

# Install PHP dependencies inside container
echo -e "${BLUE}📦 Installing Composer dependencies...${NC}"
docker-compose exec -T app composer install --no-interaction

# Generate application key if not exists
echo -e "${BLUE}🔑 Generating application key...${NC}"
docker-compose exec -T app php artisan key:generate --force || true

# Run migrations
echo -e "${BLUE}📊 Running database migrations...${NC}"
docker-compose exec -T app php artisan migrate --force

# Set permissions
echo -e "${BLUE}🔐 Setting file permissions...${NC}"
docker-compose exec -T app chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache || true
docker-compose exec -T app chmod -R 775 /var/www/storage /var/www/bootstrap/cache || true

# Start Horizon
echo -e "${BLUE}👁️  Starting Horizon for queue processing...${NC}"
docker-compose up -d horizon

# Display status
echo ""
echo -e "${GREEN}✅ Setup complete!${NC}"
echo ""
echo -e "${BLUE}📋 Service Status:${NC}"
docker-compose ps
echo ""
echo -e "${BLUE}🌐 Access the application:${NC}"
echo "   - Web UI: ${GREEN}http://localhost:8000${NC}"
echo "   - Horizon Dashboard: ${GREEN}http://localhost:8000/horizon${NC}"
echo "   - MySQL: ${GREEN}localhost:3306${NC}"
echo "   - Redis: ${GREEN}localhost:6379${NC}"
echo ""
echo -e "${BLUE}📝 Useful commands:${NC}"
echo "   - View logs: ${YELLOW}docker-compose logs -f${NC}"
echo "   - Stop services: ${YELLOW}docker-compose down${NC}"
echo "   - Restart services: ${YELLOW}docker-compose restart${NC}"
echo "   - Run artisan: ${YELLOW}docker-compose exec app php artisan [command]${NC}"
echo ""
echo -e "${GREEN}🎉 Your application is ready!${NC}"

