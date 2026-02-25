```mermaid
graph TB
    subgraph "Yandex Cloud - indicator"
        subgraph "VPC prod-dealapp-vpc"
            subgraph "ru-central1-a (192.168.2.0/24)"
                ALB1[Application Load Balancer<br/>widget-amo-loadb-prod]
                ALB2[Application Load Balancer<br/>widget-amo-loadb-dev]
                
                subgraph "Kubernetes Cluster prod-dealapp-k8s"
                    K8S_MASTER[Master Node<br/>192.168.2.33<br/>External: 84.201.134.205]
                    
                    subgraph "Node Group 1 (3 nodes)"
                        VM1[VM: cl1sfcuskk1ka71i4263-ehoq<br/>89.169.132.3]
                        VM2[VM: cl1sfcuskk1ka71i4263-agib<br/>51.250.11.244]
                        VM3[VM: cl1sfcuskk1ka71i4263-amop<br/>51.250.94.197]
                    end
                    
                    subgraph "Node Group 2 (2 nodes)"
                        VM4[VM: cl1komao1o4jt1fpvlfg-ojet<br/>46.21.245.173]
                        VM5[VM: cl1komao1o4jt1fpvlfg-eryg<br/>46.21.246.195]
                    end
                end
                
                VM6[VM: cl1kphfm8bbaslesi2b5-ajyf<br/>158.160.58.32]
                VM7[VM: cl10vgr7ot789urhtcur-okud<br/>158.160.44.28]
            end
            
            subgraph "ru-central1-c (10.3.0.0/16)"
                HELPERS[Helpers Network]
            end
            
            subgraph "ru-central1-d (10.0.0.0/16)"
                DZONE[D-Zone Network]
            end
        end
        
        subgraph "Managed Services"
            subgraph "PostgreSQL"
                DB1[dev-dealapp]
                DB2[restored-prod-dealapp]
            end
            
            subgraph "Object Storage"
                S3_1[prod-dealapp-uploads]
                S3_2[prod-dealapp-avatars]
                S3_3[prod-dealapp-attachments]
                S3_4[qolio bucket]
                S3_5[qolio-speechkit]
            end
            
            subgraph "Container Registry"
                CR[prod-dealapp-registry]
            end
            
            subgraph "API Gateway"
                GW1[amocrm-call-hook-gateway]
                GW2[qolio-ai-validator-gateway]
                GW3[amocrm-call-hook-gateway-test]
                GW4[qolio-ai-gateway]
            end
            
            subgraph "Cloud Functions"
                CF1[send-amo-calls-hooks-to-db]
                CF2[api-gateway-authorizer]
                CF3[opensearch-clean-memory]
                CF4[amo-hook-to-postgres]
            end
        end
    end
    
    subgraph "External"
        AMO[AmoCRM]
        USERS[Users]
    end
    
    %% Connections
    USERS --> ALB1
    USERS --> ALB2
    ALB1 --> K8S_MASTER
    ALB2 --> K8S_MASTER
    K8S_MASTER --> VM1
    K8S_MASTER --> VM2
    K8S_MASTER --> VM3
    K8S_MASTER --> VM4
    K8S_MASTER --> VM5
    
    GW1 --> CF1
    GW2 --> CF2
    GW3 --> CF1
    GW4 --> CF4
    
    CF1 --> DB1
    CF4 --> DB2
    
    K8S_MASTER --> S3_1
    K8S_MASTER --> S3_2
    K8S_MASTER --> S3_3
    K8S_MASTER --> S3_4
    
    AMO --> GW1
    AMO --> GW3
    
    CR --> K8S_MASTER
    
    style K8S_MASTER fill:#e1f5fe
    style ALB1 fill:#f3e5f5
    style ALB2 fill:#f3e5f5
    style DB1 fill:#e8f5e8
    style DB2 fill:#e8f5e8
```
