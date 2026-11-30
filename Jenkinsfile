pipeline {
    agent any

    triggers {
        cron('H 1 * * *')
    }

    environment {
        DOCKERHUB_CREDENTIALS = credentials('antrisehat-credentials')
    }

    stages {
        stage('Checkout') {
            steps {
                checkout scm
            }
        }

        stage('Test') {
            steps {
                bat 'docker build --target test -t antrisehat:test .'
                bat 'docker rm -f temp-test 2>nul || exit 0'
                bat 'docker create --name temp-test antrisehat:test'
                bat 'docker cp temp-test:/app/junit.xml junit.xml'
                bat 'docker rm temp-test'
            }
            post {
                always {
                    junit allowEmptyResults: true, testResults: 'junit.xml'
                }
            }
        }

        stage('Build Image') {
            steps {
                bat 'docker build -t %DOCKERHUB_CREDENTIALS_USR%/antrisehat:%BUILD_NUMBER% -t %DOCKERHUB_CREDENTIALS_USR%/antrisehat:latest .'
            }
        }

        stage('Push Image') {
            steps {
                bat '''
                    echo %DOCKERHUB_CREDENTIALS_PSW%| docker login -u %DOCKERHUB_CREDENTIALS_USR% --password-stdin
                    docker push %DOCKERHUB_CREDENTIALS_USR%/antrisehat:%BUILD_NUMBER%
                    docker push %DOCKERHUB_CREDENTIALS_USR%/antrisehat:latest
                '''
            }
        }

        stage('Deploy') {
            steps {
                withCredentials([file(credentialsId: 'antrisehat-env', variable: 'ENV_FILE')]) {
                    bat '''
                        copy /Y "%ENV_FILE%" .env
                        docker compose pull app scheduler
                        docker compose up -d --remove-orphans
                    '''
                }
            }
        }

        stage('Smoke Test') {
            steps {
                bat 'powershell -Command "Start-Sleep -Seconds 15; $res = Invoke-WebRequest -Uri http://localhost:8000/health -UseBasicParsing; if ($res.StatusCode -ne 200) { exit 1 }"'
            }
        }
    }

    post {
        success {
            echo 'Pipeline berhasil!'
        }

        failure {
            echo 'Pipeline gagal!'
        }
    }
}
