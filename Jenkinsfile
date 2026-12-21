pipeline {
    agent any

    environment {
        BOT_TOKEN = credentials('BOT_TOKEN')
        CHAT_ID = credentials('CHAT_ID')
        VM_DEVELOPMENT = credentials('VM_DEVELOPMENT_V2')
        PROJECT_NAME = 'LIS'
        APPLICATION_TYPE = 'API'
        SERVER_ENV = 'Development'
    }

    stages {
        stage('To Development') {
            steps {
                echo "Start access..."
                sh "ssh -o StrictHostKeyChecking=no root@${VM_DEVELOPMENT} 'cd /root/LIS/api;\
                git fetch;\
                git reset --hard;\
                git pull origin deploy_dev;\'"
            }
        }
        
        stage('Successfully') {
            steps {
                echo "Thank you, Jenkins!!"
            }
        }
    }
    
    post {
        success {
            sh "chmod +x ./jenkins-notifications/1-succeed-deploy-development.sh"
            sh "./jenkins-notifications/1-succeed-deploy-development.sh"
        }
        failure {
            sh "chmod +x ./jenkins-notifications/2-fail-deploy-development.sh"
            sh "./jenkins-notifications/2-fail-deploy-development.sh"
        }
    }
}