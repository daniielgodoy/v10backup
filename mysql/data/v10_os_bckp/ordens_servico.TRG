TYPE=TRIGGERS
triggers='CREATE DEFINER=`root`@`localhost` TRIGGER `trg_os_set_atualizado_d_bi` BEFORE INSERT ON `ordens_servico` FOR EACH ROW BEGIN\n  IF NEW.atualizado_em IS NULL THEN\n    SET NEW.atualizado_em = NOW();\n  END IF;\n  SET NEW.atualizado_d = DATE(NEW.atualizado_em);\nEND' 'CREATE DEFINER=`root`@`localhost` TRIGGER `trg_os_set_atualizado_d_bu` BEFORE UPDATE ON `ordens_servico` FOR EACH ROW BEGIN\n  IF NEW.atualizado_em IS NULL THEN\n    SET NEW.atualizado_em = NOW();\n  END IF;\n  SET NEW.atualizado_d = DATE(NEW.atualizado_em);\nEND'
sql_modes=524288 524288
definers='root@localhost' 'root@localhost'
client_cs_names='utf8mb4' 'utf8mb4'
connection_cl_names='utf8mb4_general_ci' 'utf8mb4_general_ci'
db_cl_names='utf8mb4_general_ci' 'utf8mb4_general_ci'
created=1764853024723459 1764853024735221
