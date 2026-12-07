#!/bin/bash
cd /d/wow/azerothcore-wotlk
docker compose pull
docker compose up -d
echo "Servidor actualizado."
