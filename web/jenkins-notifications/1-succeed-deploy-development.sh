#!/bin/bash
# Simple drop-in replacement for your current script
# Just replace your script with this one - no other changes needed!

# Extract git information (improved)
COMMIT_AUTHOR=$(git log -n 1 --pretty=format:"%cN" 2>/dev/null || echo "Unknown")
COMMIT_DATE=$(git log -n 1 --pretty=format:"%ci" 2>/dev/null || echo "")
COMMIT_MESSAGE=$(git log -n 1 --pretty=format:"%s" 2>/dev/null || echo "No message")
COMMIT_HASH=$(git rev-parse --short HEAD 2>/dev/null || echo "unknown")
BRANCH_NAME=$(git branch --show-current 2>/dev/null || echo "unknown")

# Format date nicely
FORMATTED_DATE=$(date -d "$COMMIT_DATE" "+%Y-%m-%d %H:%M:%S" 2>/dev/null || echo "$COMMIT_DATE")

# Set project details (customize these)
PROJECT_NAME="${PROJECT_NAME:-Pharmacy Management System}"
APPLICATION_TYPE="${APPLICATION_TYPE:-API}"
SERVER_ENV="${SERVER_ENV:-Development}"

# Build enhanced message
MSG=$(cat << EOF
🚀 <b>DEPLOYMENT NOTIFICATION</b> 🚀

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
ℹ️ <b>PROJECT:</b> ${PROJECT_NAME}
ℹ️ <b>APPLICATION:</b> ${APPLICATION_TYPE}
✅ <b>STATUS:</b> Success
🏷️ <b>VERSION:</b> ${BUILD_NUMBER}
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

<b>📋 COMMIT DETAILS</b>
👤 <b>Author:</b> ${COMMIT_AUTHOR}
🌿 <b>Branch:</b> <code>${BRANCH_NAME}</code>
🔗 <b>Hash:</b> <code>${COMMIT_HASH}</code>
🕐 <b>Date:</b> ${FORMATTED_DATE}
💬 <b>Message:</b> ${COMMIT_MESSAGE}

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
🖥️ <b>Environment:</b> <b>${SERVER_ENV}</b>
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
EOF
)

# URL encode the message for Telegram
ENCODED_MSG=$(echo "$MSG" | python3 -c "import sys, urllib.parse; print(urllib.parse.quote(sys.stdin.read()))")

# Send to Telegram (same as your original)
if [ -n "$MSG" ]; then
    curl -s -X POST https://api.telegram.org/bot${BOT_TOKEN}/sendMessage \
        -d chat_id=${CHAT_ID} \
        -d text="${ENCODED_MSG}" \
        -d parse_mode="HTML"
    echo "✅ Notification sent successfully!"
else
    echo "❌ Message is empty"
fi