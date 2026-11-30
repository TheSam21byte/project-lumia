# Project Lumia (prototipo)

## 1. Levantar la tienda
    docker compose up -d
    docker compose logs -f wpcli      # espera "Listo" y copia las claves WOO_*
Tienda: http://localhost:8080 · Admin: /wp-admin (admin / admin123)

## 2. Levantar Lumia
    python -m venv .venv && source .venv/bin/activate
    pip install -r requirements.txt
    cp .env.example .env              # pega ANTHROPIC_API_KEY y claves WOO_*
    python tests_smoke.py             # verifica conexión con WooCommerce
    uvicorn app.main:app --reload

## 3. Probar
    curl -X POST localhost:8000/chat -H "Content-Type: application/json" \
      -d '{"session_id":"t1","message":"¿Tienen zapatillas negras?"}'
Docs interactivas: http://localhost:8000/docs

## Reiniciar tienda desde cero
    docker compose down -v
