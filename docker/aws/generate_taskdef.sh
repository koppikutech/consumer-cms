#!/bin/bash

sed -i.bak "s#<ENV>#$ENVIRONMENT#g" ./docker/aws/ecs-task-definition.json
sed -i.bak "s#<AWS_REGION>#$AWS_REGION#g" ./docker/aws/ecs-task-definition.json
sed -i.bak "s#<AWS_ACCOUNT_ID>#$AWS_ACCOUNT_ID#g" ./docker/aws/ecs-task-definition.json
sed -i.bak "s#<FAMILY_NAME>#$FAMILY_NAME#g" ./docker/aws/ecs-task-definition.json
sed -i.bak "s#<TASK_ROLE_ARN>#$TASK_ROLE_ARN#g" ./docker/aws/ecs-task-definition.json
sed -i.bak "s#<TASK_EXECUTION_ROLE_ARN>#$TASK_EXECUTION_ROLE_ARN#g" ./docker/aws/ecs-task-definition.json
sed -i.bak "s#<TASK_CPU>#$TASK_CPU#g" ./docker/aws/ecs-task-definition.json
sed -i.bak "s#<TASK_RAM>#$TASK_RAM#g" ./docker/aws/ecs-task-definition.json
sed -i.bak "s#<DB_SECRET_NAME>#$RDS_SECRET_NAME#g" ./docker/aws/ecs-task-definition.json

sed -i.bak "s#<ENV>#$ENVIRONMENT#g" ./docker/aws/ecs-task-definition-cron.json
sed -i.bak "s#<AWS_REGION>#$AWS_REGION#g" ./docker/aws/ecs-task-definition-cron.json
sed -i.bak "s#<AWS_ACCOUNT_ID>#$AWS_ACCOUNT_ID#g" ./docker/aws/ecs-task-definition-cron.json
sed -i.bak "s#<FAMILY_NAME>#$FAMILY_NAME#g" ./docker/aws/ecs-task-definition-cron.json
sed -i.bak "s#<TASK_ROLE_ARN>#$TASK_ROLE_ARN#g" ./docker/aws/ecs-task-definition-cron.json
sed -i.bak "s#<TASK_EXECUTION_ROLE_ARN>#$TASK_EXECUTION_ROLE_ARN#g" ./docker/aws/ecs-task-definition-cron.json
sed -i.bak "s#<DB_SECRET_NAME>#$RDS_SECRET_NAME#g" ./docker/aws/ecs-task-definition-cron.json
