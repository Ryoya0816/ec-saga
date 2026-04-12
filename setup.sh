#!/bin/bash
set -e

echo "============================================"
echo "  EC-CUBE 4.3 セットアップ開始"
echo "============================================"
echo ""

cd "$(dirname "$0")"

# ステップ1: Docker コンテナ起動
echo "[1/3] Docker コンテナを起動中..."
echo "  （初回はイメージの pull に3〜5分かかります）"
echo ""
docker compose -f docker-compose.yml -f docker-compose.dev.yml up -d
echo ""
echo "[1/3] コンテナ起動完了!"
echo ""

# ステップ2: コンテナの起動を待つ
echo "[2/3] EC-CUBE コンテナの準備を待機中..."
sleep 10
echo "[2/3] 準備完了!"
echo ""

# ステップ3: EC-CUBE インストール
echo "[3/3] EC-CUBE をインストール中..."
docker compose exec -u www-data ec-cube bin/console eccube:install -n
echo ""

echo "============================================"
echo "  セットアップ完了!"
echo "============================================"
echo ""
echo "  フロント画面:  http://localhost:8080"
echo "  管理画面:      http://localhost:8080/admin"
echo "  ログインID:    admin"
echo "  パスワード:    password"
echo ""
echo "  MailCatcher:   http://localhost:1080"
echo ""
echo "============================================"

# 最終確認
echo ""
echo "コンテナの状態:"
docker compose ps
