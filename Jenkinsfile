pipeline {
    agent any

    parameters {
        booleanParam(name: 'DEMO_GAGAL', defaultValue: false,
                     description: 'Centang untuk demo: paksa stage Test GAGAL (quality gate)')
    }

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
                bat '''
                    docker build --target test --build-arg CACHEBUST=%BUILD_NUMBER% -t antrisehat:test . || exit /b 1
                    docker rm -f antrisehat-test 2>nul
                    docker create --name antrisehat-test antrisehat:test || exit /b 1
                    if exist test-results rmdir /s /q test-results
                    docker cp antrisehat-test:/app/test-results/junit.xml junit.xml || exit /b 1
                    docker rm antrisehat-test
                '''
                script {
                    def r = junit 'junit.xml'
                    if (r.failCount > 0 || r.passCount < 5) {
                        error "Test bermasalah: gagal=${r.failCount}, lolos=${r.passCount}"
                    }
                    if (params.DEMO_GAGAL) {
                        error "DEMO QUALITY GATE: test sengaja digagalkan lewat parameter DEMO_GAGAL"
                    }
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
        success { echo 'Pipeline berhasil!' }
        failure { echo 'Pipeline gagal!' }
    }
}
