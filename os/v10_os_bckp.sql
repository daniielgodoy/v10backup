-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Tempo de geração: 22/11/2025 às 16:12
-- Versão do servidor: 10.4.32-MariaDB
-- Versão do PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Banco de dados: `v10_os_bckp`
--

-- --------------------------------------------------------

--
-- Estrutura para tabela `clientes`
--

CREATE TABLE `clientes` (
  `id` int(10) UNSIGNED NOT NULL,
  `tenant_id` int(10) UNSIGNED NOT NULL,
  `shop_id` int(10) UNSIGNED DEFAULT NULL,
  `nome` varchar(150) NOT NULL,
  `cpf` varchar(20) DEFAULT NULL,
  `telefone` varchar(30) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `cep` varchar(10) DEFAULT NULL,
  `logradouro` varchar(160) DEFAULT NULL,
  `numero` varchar(15) DEFAULT NULL,
  `complemento` varchar(80) DEFAULT NULL,
  `bairro` varchar(100) DEFAULT NULL,
  `cidade` varchar(100) DEFAULT NULL,
  `uf` char(2) DEFAULT NULL,
  `observacao` text DEFAULT NULL,
  `data_cadastro` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `clientes`
--

INSERT INTO `clientes` (`id`, `tenant_id`, `shop_id`, `nome`, `cpf`, `telefone`, `email`, `cep`, `logradouro`, `numero`, `complemento`, `bairro`, `cidade`, `uf`, `observacao`, `data_cadastro`) VALUES
(1001, 1, 1, 'João Lucas', '12345678901', '(12) 98123-0001', 'joao.lucas+teste1@exemplo.com', '12500-001', 'Rua das Flores', '120', 'Casa 1', 'Centro', 'Guaratinguetá', 'SP', 'Cliente teste', '2025-10-29 16:31:30'),
(1002, 1, 1, 'Ana Paula', '23456789012', '(12) 98123-0002', 'ana.paula+teste2@exemplo.com', '12500-002', 'Av. Brasil', '450', '', 'Pedregulho', 'Guaratinguetá', 'SP', '—', '2025-10-29 16:31:30'),
(1003, 1, 1, 'Daniel Godoy', '34567890123', '(12) 98123-0003', 'daniel.godoy+teste3@exemplo.com', '12500-003', 'Rua do Silo', '2600', 'Bloco A', 'Engenho D’Água', 'Guaratinguetá', 'SP', 'Teste interno', '2025-10-29 16:31:30'),
(1004, 1, 1, 'Michele Santos', '45678901234', '(12) 98123-0004', 'michele.santos+teste4@exemplo.com', '12500-004', 'Rua Tiradentes', '88', 'Fundos', 'Vila Paraíba', 'Guaratinguetá', 'SP', 'Preferência por WhatsApp', '2025-10-29 16:31:30'),
(1005, 1, 1, 'Pedro Henrique', '56789012345', '(12) 98123-0005', 'pedro.henrique+teste5@exemplo.com', '12500-005', 'Rua XV de Novembro', '101', '', 'Jardim do Vale', 'Guaratinguetá', 'SP', '—', '2025-10-29 16:31:30'),
(1006, 1, 1, 'Will Carvalho', '67890123456', '(12) 98123-0006', 'will.carvalho+teste6@exemplo.com', '12500-006', 'Rua São José', '300', 'Casa', 'Centro', 'Guaratinguetá', 'SP', 'Cliente recorrente', '2025-10-29 16:31:30'),
(1007, 1, 1, 'Maradona Silva', '78901234567', '(12) 98123-0007', 'maradona.silva+teste7@exemplo.com', '12500-007', 'Av. JK', '999', 'Apto 42', 'Campo do Galvão', 'Guaratinguetá', 'SP', '—', '2025-10-29 16:31:30'),
(1008, 1, 1, 'Beatriz Souza', '89012345678', '(12) 98123-0008', 'beatriz.souza+teste8@exemplo.com', '12500-008', 'Rua Bahia', '77', '', 'Vila Paraíba', 'Guaratinguetá', 'SP', 'Pede orçamento primeiro', '2025-10-29 16:31:30'),
(1009, 1, 1, 'Carlos Eduardo', '90123456789', '(12) 98123-0009', 'carlos.edu+teste9@exemplo.com', '12500-009', 'Rua Goiás', '155', 'Casa', 'Pedregulho', 'Guaratinguetá', 'SP', '—', '2025-10-29 16:31:30'),
(1010, 1, 1, 'Daniela Freitas', '01234567890', '(12) 98123-0010', 'daniela.freitas+teste10@exemplo.com', '12500-010', 'Rua Maranhão', '12', 'Apto 101', 'Vila Sapé', 'Guaratinguetá', 'SP', 'Entrega em mãos', '2025-10-29 16:31:30'),
(1011, 1, 1, 'João Vitor', '11122233344', '(12) 98123-0011', 'joaovitor+teste11@exemplo.com', '12500-011', 'Rua Piauí', '233', '', 'Jardim do Vale', 'Guaratinguetá', 'SP', '—', '2025-10-29 16:31:30'),
(1012, 1, 1, 'Larissa Lima', '22233344455', '(12) 98123-0012', 'larissa.lima+teste12@exemplo.com', '12500-012', 'Rua Pernambuco', '321', 'Casa 2', 'São Benedito', 'Guaratinguetá', 'SP', '—', '2025-10-29 16:31:30'),
(1013, 1, 1, 'Ney Andrade', '33344455566', '(12) 98123-0013', 'ney.andrade+teste13@exemplo.com', '12500-013', 'Av. Independência', '700', 'Loja', 'Centro', 'Guaratinguetá', 'SP', 'Cliente corporativo', '2025-10-29 16:31:30'),
(1014, 1, 1, 'Tayná Pereira', '44455566677', '(12) 98123-0014', 'tayna.pereira+teste14@exemplo.com', '12500-014', 'Rua Espírito Santo', '45', '', 'Rocinha', 'Guaratinguetá', 'SP', '—', '2025-10-29 16:31:30'),
(1015, 1, 1, 'Mikaela Nunes', '55566677788', '(12) 98123-0015', 'mikaela.nunes+teste15@exemplo.com', '12500-015', 'Rua Santa Cruz', '401', 'Casa', 'Santa Luzia', 'Guaratinguetá', 'SP', 'Avisar por SMS', '2025-10-29 16:31:30'),
(1016, 1, 1, 'Josué Martins', '66677788899', '(12) 98123-0016', 'josue.martins+teste16@exemplo.com', '12500-016', 'Rua Acre', '210', '', 'Carmo', 'Guaratinguetá', 'SP', '—', '2025-10-29 16:31:30'),
(1017, 1, 1, 'João Luska', '77788899900', '(12) 98123-0017', 'joao.luska+teste17@exemplo.com', '12500-017', 'Rua Amazonas', '987', 'Sobrado', 'Campinho', 'Guaratinguetá', 'SP', '—', '2025-10-29 16:31:30'),
(1018, 1, 1, 'Aline Rocha', '88899900011', '(12) 98123-0018', 'aline.rocha+teste18@exemplo.com', '12500-018', 'Rua Pará', '65', 'Casa', 'Vila São João', 'Guaratinguetá', 'SP', '—', '2025-10-29 16:31:30'),
(1019, 1, 1, 'Rafael Torres', '99900011122', '(12) 98123-0019', 'rafael.torres+teste19@exemplo.com', '12500-019', 'Rua Ceará', '740', '', 'Pedregulho', 'Guaratinguetá', 'SP', '—', '2025-10-29 16:31:30'),
(1020, 1, 1, 'Camila Barbosa', '00011122233', '(12) 98123-0020', 'camila.barbosa+teste20@exemplo.com', '12500-020', 'Rua Sergipe', '28', 'Casa', 'Vila Paraíba', 'Guaratinguetá', 'SP', 'Cliente novo', '2025-10-29 16:31:30'),
(1021, 1, 1, 'João Lucas de Castro Costa', '48742330823', '(12)98189-5318', 'v108320aleky@gmail.com', '12509-480', 'Rua Djanira dos Santos Villa Nova', '110', NULL, 'Parque São Francisco III', 'Guaratinguetá', 'SP', NULL, '2025-10-31 14:01:42'),
(1022, 1, 1, 'Pamela Rodrigues', '38841047801', '12996309293', '', '12503-020', 'Rua Coronel Tamarindo', '525', '', 'Pedreira', 'Guaratinguetá', 'SP', '', '2025-11-01 15:59:07'),
(1023, 4, 3, 'Daniel Godoy', '51839043830', '12992438547', '', '12522-530', 'Rua Lima Barreto', '22', '', 'Vila Bela', 'Guaratinguetá', 'SP', '', '2025-11-07 12:03:26'),
(1033, 4, 3, 'V10', '12345678901', '12981964272', 'v108320aleky@gmail.com', '12500020', 'Praça Conselheiro Rodrigues Alves', '158', NULL, 'Centro', 'Guaratinguetá', 'SP', NULL, '2025-11-07 16:47:02'),
(1034, 5, 4, 'joao lucas', '48742330823', '12981895318', 'v108320aleky@gmail.com', '12500020', 'Praça Conselheiro Rodrigues Alves', '158', NULL, 'Centro', 'Guaratinguetá', 'SP', NULL, '2025-11-08 10:13:01'),
(1035, 5, 4, 'Daniel', '51839043830', '12992438547', 'daniielgodoy00@gmail.com', '12522530', 'Rua Lima Barreto', '22', NULL, 'Vila Bela', 'Guaratinguetá', 'SP', NULL, '2025-11-08 10:40:20'),
(1036, 4, 3, 'João Lucas', '48742330823', '12981895318', '', '12509-480', 'Rua Djanira dos Santos Villa Nova', '110', '', 'Parque São Francisco III', 'Guaratinguetá', 'SP', '', '2025-11-08 11:26:09'),
(1037, 4, 3, 'Pamela', '38841047801', '12996309293', '', '12503-020', 'Rua Coronel Tamarindo', '525', '', 'Pedreira', 'Guaratinguetá', 'SP', '', '2025-11-13 11:48:15');

-- --------------------------------------------------------

--
-- Estrutura para tabela `login`
--

CREATE TABLE `login` (
  `id` int(10) UNSIGNED NOT NULL,
  `tenant_id` int(10) UNSIGNED NOT NULL,
  `shop_id` int(10) UNSIGNED DEFAULT NULL,
  `email` varchar(190) DEFAULT NULL,
  `password_hash` varchar(255) DEFAULT NULL,
  `telefone` varchar(30) DEFAULT NULL,
  `nome` varchar(120) DEFAULT NULL,
  `handle` varchar(50) DEFAULT NULL,
  `avatar_url` varchar(255) DEFAULT NULL,
  `notify_email` tinyint(1) NOT NULL DEFAULT 1,
  `notify_push` tinyint(1) NOT NULL DEFAULT 0,
  `notify_sms` tinyint(1) NOT NULL DEFAULT 0,
  `tema` enum('dark','light','auto') NOT NULL DEFAULT 'dark',
  `idioma` varchar(10) NOT NULL DEFAULT 'pt-BR',
  `moeda` char(3) NOT NULL DEFAULT 'BRL',
  `last_login_at` datetime DEFAULT NULL,
  `last_login_ip` varchar(45) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `notify_auto` tinyint(1) NOT NULL DEFAULT 1,
  `msg_tpl_pendente` text DEFAULT NULL,
  `msg_tpl_em_andamento` text DEFAULT NULL,
  `msg_tpl_orcamento` text DEFAULT NULL,
  `msg_tpl_aguardando_retirada` text DEFAULT NULL,
  `msg_tpl_concluido` text DEFAULT NULL,
  `role` enum('admin','member') NOT NULL DEFAULT 'member',
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `login`
--

INSERT INTO `login` (`id`, `tenant_id`, `shop_id`, `email`, `password_hash`, `telefone`, `nome`, `handle`, `avatar_url`, `notify_email`, `notify_push`, `notify_sms`, `tema`, `idioma`, `moeda`, `last_login_at`, `last_login_ip`, `created_at`, `updated_at`, `notify_auto`, `msg_tpl_pendente`, `msg_tpl_em_andamento`, `msg_tpl_orcamento`, `msg_tpl_aguardando_retirada`, `msg_tpl_concluido`, `role`, `is_active`) VALUES
(5, 4, 3, 'daniielgodoy00@gmail.com', '$2y$10$vJQVvMm9bKkodpDxTNPWFeK4KEb/utVDlKQ0IF0.AQJFvQZaTNO0q', '', 'E1213', '', 'uploads/avatars/u5.jpg', 1, 0, 0, 'dark', 'pt-BR', 'BRL', '2025-11-22 11:10:39', '::1', '2025-11-07 11:27:35', '2025-11-22 11:41:33', 1, NULL, NULL, NULL, NULL, NULL, 'admin', 1),
(6, 5, 4, 'jlucaco@gmail.com', '$2y$10$n.9wPKnI/33P8S9wn12NVOfbxE0xM7C1Ir1mse37pT.lurGoXh8ry', '', 'João Lucas', 'jlucaco', NULL, 1, 0, 0, 'dark', 'pt-BR', 'BRL', '2025-11-22 10:31:11', '::1', '2025-11-07 11:57:12', '2025-11-22 10:31:11', 1, NULL, NULL, NULL, NULL, NULL, 'admin', 1),
(8, 4, 3, NULL, '$2y$10$IRvkAHtkvaHsiyHRQL..AelVudzqBlDWpAZETP9JPq2TyG/na4e2C', '', 'Josue', 'josuev102', NULL, 1, 0, 0, 'dark', 'pt-BR', 'BRL', '2025-11-14 11:35:29', '::1', '2025-11-10 10:33:29', '2025-11-14 11:35:29', 1, NULL, NULL, NULL, NULL, NULL, 'member', 1),
(9, 4, 3, NULL, '$2y$10$ZPN51ru/dj/ejyBLCdmSPOfLVPyBAp7Qbpu682RSz.JHhHOdqtsiC', '', 'João Lucas', 'jlucacov10', NULL, 1, 0, 0, 'dark', 'pt-BR', 'BRL', '2025-11-19 11:23:07', '127.0.0.1', '2025-11-10 11:58:01', '2025-11-21 17:53:00', 1, NULL, NULL, NULL, NULL, NULL, 'member', 1),
(10, 5, 4, NULL, '$2y$10$/1SSFzO4vzuntZN70tSfxu2/WsCp7OKvMbzEJfpuxunJXfBAHBofu', '', 'eduardo campos', 'edugovernador', NULL, 1, 0, 0, 'dark', 'pt-BR', 'BRL', '2025-11-13 15:44:28', '::1', '2025-11-13 15:43:52', '2025-11-21 16:54:00', 1, NULL, NULL, NULL, NULL, NULL, 'member', 0);

-- --------------------------------------------------------

--
-- Estrutura para tabela `notifications`
--

CREATE TABLE `notifications` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `tenant_id` int(10) UNSIGNED NOT NULL,
  `shop_id` int(10) UNSIGNED DEFAULT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `type` varchar(40) DEFAULT NULL,
  `title` varchar(120) NOT NULL,
  `body` text DEFAULT NULL,
  `link_url` varchar(255) DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `read_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `notifications`
--

INSERT INTO `notifications` (`id`, `tenant_id`, `shop_id`, `user_id`, `type`, `title`, `body`, `link_url`, `is_read`, `read_at`, `created_at`) VALUES
(1, 4, 3, 5, 'test', 'Teste de notificação', 'Isso é uma notificação de teste criada em 21/11/2025 19:07:54', 'os.php', 1, '2025-11-21 16:11:16', '2025-11-21 15:07:54'),
(2, 4, 3, NULL, 'os_status', 'OS #10703 → EM ANDAMENTO', 'Daniel Godoy • S24', 'os.php?open=10703', 1, '2025-11-21 16:11:20', '2025-11-21 15:53:01'),
(3, 4, 3, NULL, 'os_status', 'OS #10703 → PENDENTE', 'Daniel Godoy • S24', 'os.php?open=10703', 1, '2025-11-21 16:11:18', '2025-11-21 15:53:08'),
(4, 4, 3, NULL, 'os_status', 'OS #10703 → EM ANDAMENTO', 'Daniel Godoy • S24', 'os.php?open=10703', 1, '2025-11-21 16:29:05', '2025-11-21 16:11:30'),
(5, 4, 3, 5, 'os_delete', 'OS #10702 excluída', NULL, NULL, 1, '2025-11-21 16:29:05', '2025-11-21 16:26:16'),
(6, 4, 3, 5, 'os_delete', 'OS #10703 excluída', NULL, NULL, 1, '2025-11-21 16:29:05', '2025-11-21 16:29:01'),
(7, 4, 3, NULL, 'os_status', 'OS #10700 → EM ANDAMENTO', 'João Lucas • Mi 11 Lite', 'os.php?open=10700', 1, '2025-11-21 16:35:22', '2025-11-21 16:35:16'),
(8, 5, 4, 6, 'os_delete', 'OS #10696 excluída', NULL, NULL, 1, '2025-11-21 16:50:10', '2025-11-21 16:50:03'),
(9, 5, 4, NULL, 'cliente_update', 'Cliente atualizado', 'Daniel • 12992438547', 'clientes.php?open=1035', 1, '2025-11-21 16:53:43', '2025-11-21 16:50:36');

-- --------------------------------------------------------

--
-- Estrutura para tabela `ordens_servico`
--

CREATE TABLE `ordens_servico` (
  `id` int(11) NOT NULL,
  `tenant_id` int(10) UNSIGNED NOT NULL,
  `shop_id` int(10) UNSIGNED DEFAULT NULL,
  `responsavel_id` int(11) DEFAULT NULL,
  `client_id` int(10) UNSIGNED DEFAULT NULL,
  `nome` varchar(120) DEFAULT NULL,
  `telefone` varchar(20) DEFAULT NULL,
  `cpf` varchar(20) DEFAULT NULL,
  `endereco` varchar(255) DEFAULT NULL,
  `modelo` varchar(100) DEFAULT NULL,
  `servico` varchar(150) DEFAULT NULL,
  `data_entrada` date DEFAULT NULL,
  `hora_entrada` time DEFAULT NULL,
  `data_conclusao` datetime DEFAULT NULL,
  `senha_padrao` varchar(100) DEFAULT NULL,
  `senha_escrita` varchar(100) DEFAULT NULL,
  `pagamento_tipo` enum('entrada','retirada','nenhum') DEFAULT 'nenhum',
  `status` enum('pendente','em_andamento','concluido','cancelado','aguardando_retirada','orcamento') DEFAULT 'pendente',
  `observacao` varchar(1000) DEFAULT NULL,
  `pdf_path` varchar(255) DEFAULT NULL,
  `criado_em` timestamp NOT NULL DEFAULT current_timestamp(),
  `atualizado_em` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  `valor_total` decimal(10,2) DEFAULT 0.00,
  `valor_pix` decimal(10,2) NOT NULL DEFAULT 0.00,
  `valor_dinheiro` decimal(10,2) NOT NULL DEFAULT 0.00,
  `valor_credito` decimal(10,2) NOT NULL DEFAULT 0.00,
  `valor_debito` decimal(10,2) NOT NULL DEFAULT 0.00,
  `valor_dinheiro_pix` decimal(10,2) DEFAULT 0.00,
  `valor_cartao` decimal(10,2) DEFAULT 0.00,
  `metodo_pagamento` varchar(50) DEFAULT NULL,
  `pago` tinyint(1) DEFAULT 0,
  `atualizado_d` date GENERATED ALWAYS AS (cast(`atualizado_em` as date)) STORED
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `ordens_servico`
--

INSERT INTO `ordens_servico` (`id`, `tenant_id`, `shop_id`, `responsavel_id`, `client_id`, `nome`, `telefone`, `cpf`, `endereco`, `modelo`, `servico`, `data_entrada`, `hora_entrada`, `data_conclusao`, `senha_padrao`, `senha_escrita`, `pagamento_tipo`, `status`, `observacao`, `pdf_path`, `criado_em`, `atualizado_em`, `valor_total`, `valor_pix`, `valor_dinheiro`, `valor_credito`, `valor_debito`, `valor_dinheiro_pix`, `valor_cartao`, `metodo_pagamento`, `pago`) VALUES
(2, 1, 1, NULL, NULL, 'João Lucas', '12981976543', '87865432109', 'Rua Lima Barreto, 22', 'G10', 'Tela', '2025-10-10', '16:44:00', '2025-10-29 11:26:36', '1-5-9', '', 'retirada', 'concluido', 'Ta todo mijado e cagado pelo cachorro', NULL, '2025-10-09 19:45:13', '2025-11-07 13:31:39', 140.00, 100.00, 0.00, 40.00, 0.00, 0.00, 0.00, 'pix+credito', 1),
(3, 1, 1, NULL, NULL, 'Ana C C Soares', '21261627', '0000000000', 'Rua Lima Barreto', 'a32', 'bateria', '2025-10-09', '16:59:00', NULL, '', '', 'retirada', 'concluido', 'a', NULL, '2025-10-09 19:59:20', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(4, 1, 1, NULL, NULL, 'Daniel Godoy', '(12) 99737-7620', '123.456.789-00', 'Rua do Silo, 2600 - Engenho D\'água', 'Galaxy A32', 'Troca de tela', '2025-10-09', '10:15:00', NULL, '1-5-9', '', 'retirada', 'cancelado', 'Tela quebrada após queda.', NULL, '2025-10-09 20:01:43', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(5, 1, 1, NULL, NULL, 'Ana Cristina', '(12) 98888-1234', '987.654.321-00', 'Av. Brasil, 123 - Centro', 'iPhone 11', 'Troca de bateria', '2025-10-08', '14:20:00', NULL, '2-4-8', '1234', 'entrada', 'aguardando_retirada', 'Cliente solicitou urgência.', NULL, '2025-10-09 20:01:43', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(6, 1, 1, NULL, NULL, 'João Luska', '(12) 97777-2222', '555.666.777-88', 'Rua Paraná, 55 - Jardim das Flores', 'Moto G10', 'Troca de conector de carga', '2025-10-06', '09:00:00', NULL, '', 'abcd', 'retirada', 'concluido', 'Aparelho com oxidação leve.', NULL, '2025-10-09 20:01:43', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(7, 1, 1, NULL, NULL, 'Mikaela Torres', '(12) 99999-1111', '111.222.333-44', 'Rua Minas Gerais, 987 - Boa Vista', 'Redmi Note 10', 'Substituição de display', '2025-10-05', '11:45:00', NULL, '3-6-9', '', 'entrada', 'pendente', 'Display sem imagem após impacto.', NULL, '2025-10-09 20:01:43', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(8, 1, 1, NULL, NULL, 'Wellington Silva', '(12) 93456-8888', '999.888.777-66', 'Rua São Paulo, 890 - Campo Belo', 'Samsung A20', 'Troca de microfone', '2025-10-04', '13:30:00', NULL, '', 'senha123', 'retirada', 'pendente', 'Cliente informou mau funcionamento após queda.', NULL, '2025-10-09 20:01:43', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(9, 1, 1, NULL, NULL, 'Michele Costa', '(12) 93210-5678', '444.555.666-77', 'Rua dos Pinheiros, 300 - Centro', 'iPhone XR', 'Troca de câmera traseira', '2025-10-03', '16:10:00', NULL, '1-2-3-6', '', 'entrada', 'pendente', 'Cliente relatou falha intermitente.', NULL, '2025-10-09 20:01:43', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(10, 1, 1, NULL, NULL, 'Daniel Godoy', '12992438547', 't6656464', 'Rua Lima Barreto, 22', 'a54', 'tela', '2025-10-09', '17:23:00', NULL, '1-2-5-4-7-8-9-6-3', '', 'retirada', 'pendente', 'dfgjhjg', NULL, '2025-10-09 20:23:11', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(11, 1, 1, NULL, NULL, 'Daniel', '12992438547', '00000000000', 'Rua tal 234', 'A32', 'Tela', '2025-10-09', '21:00:00', NULL, '', '', 'retirada', 'pendente', 'Tela quebrada', NULL, '2025-10-10 00:01:36', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(12, 1, 1, NULL, NULL, 'Daniel', '12992438547', '00000000000', 'Rua tal 234', 'A32', 'Tela', '2025-10-09', '21:00:00', NULL, '', '', 'retirada', 'orcamento', 'Tela quebrada', NULL, '2025-10-10 00:01:45', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(13, 1, 1, NULL, NULL, 'Daniel', '12992438547', '00000000000', 'Rua tal 234', 'A32', 'Tela', '2025-10-09', '21:00:00', NULL, '', '', 'retirada', 'concluido', 'Tela quebrada', NULL, '2025-10-10 00:01:54', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(14, 1, 1, NULL, NULL, 'Daniel Godoy', '(12) 99737-7620', '123.456.789-00', 'Rua do Silo, 2600 - Engenho D’água', 'Galaxy A32', 'Troca de tela', '2025-10-10', '09:15:00', '2025-10-10 16:28:07', '1-2-5-8', '', 'nenhum', 'concluido', 'Aparelho com trinca lateral', NULL, '2025-10-10 12:48:44', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(15, 1, 1, NULL, NULL, 'Ana Cristina', '(12) 98888-5544', '321.654.987-00', 'Rua São João, 45', 'iPhone 11', 'Troca de bateria', '2025-10-10', '10:05:00', NULL, '2-5-8', '1234', 'nenhum', 'concluido', 'Bateria descarregando rápido', NULL, '2025-10-10 12:48:44', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(16, 1, 1, NULL, NULL, 'Michele Costa', '(12) 99123-8899', '159.753.456-00', 'Av. Presidente Vargas, 90', 'Redmi Note 10', 'Troca de microfone', '2025-10-10', '11:40:00', NULL, '3-6-9', '', 'nenhum', 'concluido', 'Sem som nas chamadas', NULL, '2025-10-10 12:48:44', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(19, 1, 1, NULL, NULL, 'Mikaela Torres', '(12) 99622-7788', '852.456.159-00', 'Rua Brasil, 500', 'iPhone XR', 'Troca de câmera traseira', '2025-10-10', '15:10:00', '2025-10-16 09:38:33', '1-4-7', '', 'nenhum', 'concluido', 'Câmera com manchas na imagem', NULL, '2025-10-16 12:48:44', '2025-11-07 13:31:39', 100.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 'pix', 1),
(10002, 1, 1, NULL, NULL, 'Maria Souza', '(12) 98888-0002', '987.654.321-00', 'Rua B, 200', 'iPhone 11', 'Troca de bateria', '2025-10-10', '10:05:00', '2025-10-15 18:03:12', '2-4-8', '', 'entrada', 'concluido', 'h=gay', NULL, '2025-10-15 19:18:09', '2025-11-07 13:31:39', 200.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 'pix', 1),
(10009, 1, 1, NULL, NULL, 'João', '12999999999', '90990990990', 'Rua Tupi Guarani', 'G10', 'Jogar no lixo', '2025-10-16', '10:08:00', '2025-10-20 17:09:12', '', '', 'nenhum', 'concluido', 'Não presta mais', NULL, '2025-10-16 18:08:58', '2025-11-07 13:31:39', 120.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 'credito', 1),
(10010, 1, 1, NULL, NULL, 'Daniel', '12992438547', '51839043830', 'Rua Lima Barreto, 22 — Vila Bela — Guaratinguetá/SP — CEP 12522-530', 'S24', 'Bateria', '2025-10-22', '10:54:00', '2025-10-23 18:01:36', '', '', 'nenhum', 'concluido', 'Não carrega', NULL, '2025-10-23 18:55:15', '2025-11-07 13:31:39', 100.00, 100.00, 0.00, 0.00, 0.00, 100.00, 150.00, 'pix', 1),
(10011, 1, 1, NULL, NULL, 'joao lucas', '12981964272', '48742330823', 'Praça Conselheiro Rodrigues Alves, 158 — Centro — Guaratinguetá/SP — CEP 12500-020', 'g10', 'SP', '2025-10-23', '16:49:00', '2025-10-23 16:50:16', '4', '', 'nenhum', 'concluido', 'molhado', NULL, '2025-10-24 00:49:54', '2025-11-07 13:31:39', 200.00, 0.00, 200.00, 0.00, 0.00, 200.00, 220.00, 'dinheiro', 1),
(10012, 1, 1, NULL, NULL, 'Pamela', '12981765423', '8976542201', 'Rua Coronel Tamarindo, 525 — Pedreira — Guaratinguetá/SP — CEP 12503-020', 'G10', 'Troca de tela', '2025-10-24', '10:50:00', '2025-10-24 11:04:52', '1-4-7-8-9-3-6', '', 'nenhum', 'concluido', 'Não liga', NULL, '2025-10-24 18:53:10', '2025-11-07 13:31:39', 190.00, 100.00, 0.00, 90.00, 0.00, 150.00, 180.00, '', 1),
(10013, 1, 1, NULL, NULL, 'Ana Paula Silva', '(12) 98888-7777', '123.456.789-09', 'Rua das Andorinhas, 123 — Centro — Guaratinguetá/SP — CEP 12500-000', 'teste', 'teste', '2025-10-28', '10:34:00', '2025-10-28 11:30:08', '', '', 'nenhum', 'concluido', 'teste', NULL, '2025-10-28 17:34:30', '2025-11-07 13:31:39', 40.00, 10.00, 10.00, 10.00, 10.00, 120.00, 140.00, 'pix+dinheiro+credito+debito', 1),
(10014, 1, 1, NULL, NULL, 'Ana Paula Silva', '(12) 98888-7777', '12345678909', 'Rua das Andorinhas, 123 — Centro — Guaratinguetá/SP — CEP 12500-000', 'teste', 'teste', '2025-10-28', '11:31:00', NULL, '', '', 'nenhum', 'orcamento', '', NULL, '2025-10-28 18:31:23', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(10015, 1, 1, NULL, NULL, 'Valéria Dias', '18907476999', '35672583665', NULL, 'Moto G20', 'Câmera frontal', '2025-10-24', '04:37:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 122.55, 62.42, 0.00, 0.00, 0.00, NULL, 1),
(10016, 1, 1, NULL, NULL, 'Maurício Torres', '59938324546', '41387325436', NULL, 'iPhone 13', 'Atualização de sistema', '2025-09-21', '05:48:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 396.94, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10017, 1, 1, NULL, NULL, 'Henrique Duarte', '85935699070', '92874591762', NULL, 'Redmi Note 10', 'Substituição flex sub', '2025-10-21', '22:38:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 279.39, 0.00, 281.00, 0.00, 0.00, NULL, 1),
(10018, 1, 1, NULL, NULL, 'Ingrid Falcão', '14909566906', '10466782448', NULL, 'iPhone XR', 'Lente da câmera', '2025-07-22', '03:21:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 437.17, 0.00, 272.00, 0.00, 0.00, NULL, 1),
(10019, 1, 1, NULL, NULL, 'Luana Ribeiro', '63959858193', '84986563794', NULL, 'iPhone 11', 'Tampa traseira', '2025-07-07', '14:55:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 125.46, 0.00, 641.83, 16.00, 0.00, 0.00, NULL, 1),
(10020, 1, 1, NULL, NULL, 'Vinícius Moreira', '52999734966', '47453820992', NULL, 'iPhone 12', 'Substituição gaveta SIM', '2025-09-10', '21:04:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 285.09, 0.00, 378.00, 0.00, 0.00, NULL, 1),
(10021, 1, 1, NULL, NULL, 'Sabrina Correia', '89940401773', '66869655778', NULL, 'Samsung S10', 'Reparo Wi-Fi', '2025-10-04', '19:52:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 28.42, 0.00, 953.70, 196.00, 0.00, 0.00, NULL, 1),
(10022, 1, 1, NULL, NULL, 'Juliana Prado', '62964746443', '15519701156', NULL, 'Moto G10', 'Aplicação de película', '2025-07-07', '01:50:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 366.32, 0.00, 109.71, 27.00, 0.00, 0.00, NULL, 1),
(10023, 1, 1, NULL, NULL, 'Matheus Araújo', '15937325235', '36138455722', NULL, 'iPhone 11', 'Substituição flex sub', '2025-10-08', '15:50:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 179.57, 0.00, 51.00, 0.00, 0.00, NULL, 1),
(10024, 1, 1, NULL, NULL, 'Nicole Siqueira', '50901826409', '50283970054', NULL, 'Redmi Note 8', 'Limpeza interna', '2025-09-17', '00:25:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.87, 0.00, 599.71, 0.00, 0.00, 0.00, NULL, 1),
(10025, 1, 1, NULL, NULL, 'Bruna Santos', '55934670228', '25798402198', NULL, 'Samsung A20', 'Substituição flex power', '2025-07-04', '04:32:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 320.55, 0.00, 426.53, 0.00, 0.00, 0.00, NULL, 1),
(10026, 1, 1, NULL, NULL, 'Paulo César', '61968392460', '01271100633', NULL, 'Moto G50', 'Substituição flex sub', '2025-09-14', '02:49:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 310.00, 0.00, 0.00, NULL, 1),
(10027, 1, 1, NULL, NULL, 'Gabriela Ramos', '66961918334', '52595078027', NULL, 'Samsung S21', 'Aplicação de película', '2025-08-29', '02:07:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 18.72, 12.73, 88.46, 0.00, 0.00, 0.00, NULL, 1),
(10028, 1, 1, NULL, NULL, 'Camila Rocha', '24906353529', '56574430299', NULL, 'iPhone 12', 'Microfone', '2025-08-30', '11:12:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 247.09, 665.00, 0.00, 0.00, NULL, 1),
(10029, 1, 1, NULL, NULL, 'Rodrigo Barros', '84962642805', '14674432533', NULL, 'iPhone XR', 'Alto-falante', '2025-10-13', '14:32:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 194.34, 0.00, 277.56, 617.00, 0.00, 0.00, NULL, 1),
(10030, 1, 1, NULL, NULL, 'Patrícia Lima', '29949148388', '05784752476', NULL, 'Samsung A32', 'Substituição gaveta SIM', '2025-09-04', '06:45:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 61.48, 710.33, 10.35, 0.00, 0.00, 0.00, NULL, 1),
(10031, 1, 1, NULL, NULL, 'Daniela Pires', '62948035334', '03192042118', NULL, 'Samsung A20', 'Câmera traseira', '2025-08-23', '15:12:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 53.42, 170.58, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10032, 1, 1, NULL, NULL, 'Yasmin Duarte', '88985197403', '24590033646', NULL, 'Redmi Note 8', 'Recuperação de software', '2025-08-27', '21:07:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 584.95, 222.03, 0.00, 75.00, 0.00, 0.00, NULL, 1),
(10033, 1, 1, NULL, NULL, 'Queila Moraes', '53965134187', '24849964330', NULL, 'Moto G10', 'Alto-falante', '2025-09-21', '15:00:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 714.89, 0.00, 284.00, 0.00, 0.00, NULL, 1),
(10034, 1, 1, NULL, NULL, 'Yasmin Duarte', '83974227197', '51007421834', NULL, 'Nokia 5.3', 'Troca de bateria', '2025-08-27', '02:52:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 329.31, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10035, 1, 1, NULL, NULL, 'Rodrigo Barros', '22934690924', '40689871652', NULL, 'Nokia 5.3', 'Alto-falante', '2025-09-14', '17:25:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 149.00, 0.00, 0.00, NULL, 1),
(10036, 1, 1, NULL, NULL, 'Yasmin Duarte', '54951261641', '97616668061', NULL, 'Redmi Note 10', 'Substituição flex power', '2025-10-29', '17:34:00', NULL, NULL, NULL, 'nenhum', 'pendente', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(10037, 1, 1, NULL, NULL, 'Pamela Ferreira', '81923543305', '63241048035', NULL, 'Redmi Note 8', 'Recuperação de software', '2025-10-22', '16:22:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 22.75, 25.62, 1133.54, 0.00, 0.00, 0.00, NULL, 1),
(10038, 1, 1, NULL, NULL, 'Camila Rocha', '85955077726', '53960746207', NULL, 'iPhone 12', 'Substituição flex sub', '2025-10-27', '05:34:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 282.61, 25.17, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10039, 1, 1, NULL, NULL, 'João Lucas', '13952537075', '08264129055', NULL, 'Redmi Note 8', 'Substituição flex power', '2025-10-04', '16:07:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 1186.75, 0.00, 87.69, 1.00, 0.00, 0.00, NULL, 1),
(10040, 1, 1, NULL, NULL, 'Henrique Duarte', '84932608340', '36206551139', NULL, 'Samsung A20', 'Reparo Wi-Fi', '2025-07-15', '19:43:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 546.91, 0.00, 0.00, 0.00, NULL, 1),
(10041, 1, 1, NULL, NULL, 'Mariana Oliveira', '36944445674', '15384221151', NULL, 'Samsung S10', 'Limpeza interna', '2025-07-15', '03:19:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 109.02, 939.28, 0.00, 0.00, 0.00, NULL, 1),
(10042, 1, 1, NULL, NULL, 'Pamela Ferreira', '95902129112', '32233913407', NULL, 'Samsung A32', 'Microfone', '2025-07-07', '09:52:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 86.74, 134.68, 367.00, 0.00, 0.00, NULL, 1),
(10043, 1, 1, NULL, NULL, 'Gabriela Ramos', '94995257180', '24199242885', NULL, 'Moto G20', 'Higienização geral', '2025-07-03', '13:54:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 132.70, 0.00, 109.79, 199.00, 0.00, 0.00, NULL, 1),
(10044, 1, 1, NULL, NULL, 'Uelinton Moraes', '73988364246', '11663003140', NULL, 'iPhone XR', 'Lente da câmera', '2025-08-12', '08:50:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 85.43, 5.27, 1374.00, 0.00, 0.00, NULL, 1),
(10045, 1, 1, NULL, NULL, 'Yasmin Duarte', '17933732582', '64717405635', NULL, 'iPhone 13', 'Recuperação de software', '2025-08-29', '18:39:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 634.00, 0.00, 0.00, NULL, 1),
(10046, 1, 1, NULL, NULL, 'Maurício Torres', '53969095375', '74226844512', NULL, 'Samsung A32', 'Câmera traseira', '2025-10-23', '02:14:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.55, 0.00, 317.28, 338.00, 0.00, 0.00, NULL, 1),
(10047, 1, 1, NULL, NULL, 'Matheus Araújo', '59904856758', '48098442990', NULL, 'Samsung A20', 'Substituição flex sub', '2025-08-20', '14:20:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 1393.63, 0.00, 0.00, 0.00, NULL, 1),
(10048, 1, 1, NULL, NULL, 'Matheus Araújo', '19911347270', '52928774794', NULL, 'Redmi Note 8', 'Troca de bateria', '2025-10-12', '00:42:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 25.44, 0.00, 25.74, 35.00, 0.00, 0.00, NULL, 1),
(10049, 1, 1, NULL, NULL, 'Patrícia Lima', '48925067916', '43408569597', NULL, 'Redmi Note 10', 'Atualização de sistema', '2025-08-02', '12:15:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 6.27, 0.00, 78.52, 0.00, 0.00, 0.00, NULL, 1),
(10050, 1, 1, NULL, NULL, 'Uelinton Moraes', '16906266134', '27340506460', NULL, 'Redmi Note 10', 'Substituição gaveta SIM', '2025-10-01', '13:36:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 719.42, 0.00, 479.78, 0.00, 0.00, 0.00, NULL, 1),
(10051, 1, 1, NULL, NULL, 'Renan Tavares', '66932413514', '39661774008', NULL, 'Moto G50', 'Substituição flex sub', '2025-07-25', '22:06:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 185.60, 327.75, 0.00, 37.00, 0.00, 0.00, NULL, 1),
(10052, 1, 1, NULL, NULL, 'Hugo Rezende', '28912849853', '78816574882', NULL, 'Moto G10', 'Reparo Wi-Fi', '2025-10-12', '15:22:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 169.32, 0.00, 743.12, 0.00, 0.00, 0.00, NULL, 1),
(10053, 1, 1, NULL, NULL, 'Thiago Martins', '65947055890', '55394590126', NULL, 'Samsung A20', 'Atualização de sistema', '2025-09-16', '18:09:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 70.86, 0.00, 972.65, 0.00, 0.00, 0.00, NULL, 1),
(10054, 1, 1, NULL, NULL, 'Juliana Prado', '62907928282', '61669759688', NULL, 'iPhone 13', 'Alto-falante', '2025-07-05', '03:01:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 1230.95, 1.86, 154.00, 0.00, 0.00, NULL, 1),
(10055, 1, 1, NULL, NULL, 'Tatiane Nogueira', '94912582305', '62554088651', NULL, 'Redmi Note 8', 'Atualização de sistema', '2025-08-16', '17:54:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 364.54, 1044.00, 0.00, 0.00, NULL, 1),
(10056, 1, 1, NULL, NULL, 'Pedro Almeida', '64905707613', '48874229411', NULL, 'Moto G20', 'Aplicação de película', '2025-10-16', '11:28:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 467.54, 81.95, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10057, 1, 1, NULL, NULL, 'Nathalia Campos', '95915071241', '97322201719', NULL, 'iPhone 11', 'Alto-falante', '2025-09-27', '04:05:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 13.49, 934.92, 0.00, 1.00, 0.00, 0.00, NULL, 1),
(10058, 1, 1, NULL, NULL, 'Henrique Duarte', '61956015507', '89989738600', NULL, 'Moto G50', 'Lente da câmera', '2025-08-13', '06:49:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 411.26, 224.78, 0.00, 0.00, 0.00, NULL, 1),
(10059, 1, 1, NULL, NULL, 'Juliana Prado', '53979180429', '85431867705', NULL, 'Samsung S21', 'Tampa traseira', '2025-07-19', '02:38:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 815.45, 23.00, 0.00, 0.00, NULL, 1),
(10060, 1, 1, NULL, NULL, 'Uelinton Moraes', '49999663729', '94713061454', NULL, 'iPhone 13', 'Alto-falante', '2025-09-14', '18:44:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 98.13, 326.61, 0.00, 0.00, 0.00, NULL, 1),
(10061, 1, 1, NULL, NULL, 'Tatiane Nogueira', '14974858986', '11028947077', NULL, 'iPhone 11', 'Alto-falante', '2025-07-03', '12:15:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 105.73, 530.63, 0.00, 160.00, 0.00, 0.00, NULL, 1),
(10062, 1, 1, NULL, NULL, 'Yasmin Duarte', '34937024833', '02678025911', NULL, 'Realme 7', 'Troca de tela', '2025-08-18', '13:11:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 44.27, 489.00, 0.00, 0.00, NULL, 1),
(10063, 1, 1, NULL, NULL, 'Henrique Duarte', '19951724693', '61295243964', NULL, 'Redmi Note 8', 'Limpeza interna', '2025-09-06', '02:35:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 240.84, 34.00, 0.00, 0.00, NULL, 1),
(10064, 1, 1, NULL, NULL, 'Elaine Alves', '40970140688', '70831866354', NULL, 'iPhone 12', 'Aplicação de película', '2025-08-29', '02:01:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 674.64, 0.00, 0.00, 0.00, NULL, 1),
(10065, 1, 1, NULL, NULL, 'Pedro Almeida', '77967538273', '39809692610', NULL, 'Samsung S10', 'Alto-falante', '2025-07-04', '12:08:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 1245.04, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10066, 1, 1, NULL, NULL, 'Aline Souza', '39926201702', '39909065393', NULL, 'Moto G20', 'Substituição flex power', '2025-08-24', '04:40:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 4.73, 113.38, 23.55, 0.00, 0.00, 0.00, NULL, 1),
(10067, 1, 1, NULL, NULL, 'Queila Moraes', '42995044946', '55236127781', NULL, 'iPhone 11', 'Substituição gaveta SIM', '2025-10-16', '04:12:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 195.39, 0.00, 950.00, 0.00, 0.00, NULL, 1),
(10068, 1, 1, NULL, NULL, 'Mariana Oliveira', '48926734298', '29295601870', NULL, 'iPhone XR', 'Atualização de sistema', '2025-10-13', '22:53:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 154.02, 47.53, 1021.00, 0.00, 0.00, NULL, 1),
(10069, 1, 1, NULL, NULL, 'Bruna Santos', '42962244355', '05596893442', NULL, 'Redmi Note 8', 'Lente da câmera', '2025-09-09', '04:30:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 1057.73, 278.40, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10070, 1, 1, NULL, NULL, 'Paulo César', '52963824467', '65554484052', NULL, 'Samsung S10', 'Alto-falante', '2025-07-12', '12:01:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 416.33, 0.00, 0.00, 606.00, 0.00, 0.00, NULL, 1),
(10071, 1, 1, NULL, NULL, 'Nicole Siqueira', '62979314200', '84264564564', NULL, 'iPhone XR', 'Câmera traseira', '2025-08-26', '20:24:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 676.83, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10072, 1, 1, NULL, NULL, 'Aline Souza', '20996038620', '48619613648', NULL, 'Nokia 5.3', 'Recuperação de software', '2025-07-31', '09:02:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 117.54, 62.96, 0.00, 0.00, 0.00, NULL, 1),
(10073, 1, 1, NULL, NULL, 'Gabriela Ramos', '34930807617', '51698989840', NULL, 'Redmi Note 10', 'Recuperação de software', '2025-07-10', '21:30:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 1072.00, 0.00, 0.00, NULL, 1),
(10074, 1, 1, NULL, NULL, 'Matheus Araújo', '17936329387', '24740776479', NULL, 'Moto G20', 'Aplicação de película', '2025-10-27', '11:28:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 62.66, 550.18, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10075, 1, 1, NULL, NULL, 'Valéria Dias', '16928383878', '95001051174', NULL, 'Samsung S21', 'Substituição gaveta SIM', '2025-07-01', '17:08:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 1467.49, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10076, 1, 1, NULL, NULL, 'Mariana Oliveira', '88961938600', '45252041159', NULL, 'Moto G50', 'Troca de tela', '2025-07-14', '09:52:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 1421.00, 0.00, 0.00, NULL, 1),
(10077, 1, 1, NULL, NULL, 'Vinícius Moreira', '13936851911', '29789283641', NULL, 'Samsung S21', 'Atualização de sistema', '2025-09-10', '23:43:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 417.63, 0.00, 652.00, 0.00, 0.00, NULL, 1),
(10078, 1, 1, NULL, NULL, 'Gustavo Nunes', '69977593933', '10684765434', NULL, 'iPhone XR', 'Recuperação de software', '2025-08-29', '09:30:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 242.10, 985.00, 0.00, 0.00, NULL, 1),
(10079, 1, 1, NULL, NULL, 'Queila Moraes', '21968716942', '29590661261', NULL, 'Samsung A32', 'Troca de tela', '2025-09-26', '06:01:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 1248.81, 0.00, 0.00, 0.00, NULL, 1),
(10080, 1, 1, NULL, NULL, 'Gustavo Nunes', '91941590139', '29630433960', NULL, 'Moto G50', 'Atualização de sistema', '2025-07-21', '20:27:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 251.08, 292.90, 730.00, 0.00, 0.00, NULL, 1),
(10081, 1, 1, NULL, NULL, 'Renan Tavares', '70966637779', '62555017139', NULL, 'Asus Zenfone 6', 'Tampa traseira', '2025-08-31', '11:44:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 46.49, 22.25, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10082, 1, 1, NULL, NULL, 'Anderson Brito', '80906192610', '23443894630', NULL, 'Samsung S21', 'Troca de bateria', '2025-07-31', '06:54:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 197.97, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10083, 1, 1, NULL, NULL, 'Juliana Prado', '23991336901', '61191583039', NULL, 'Moto G50', 'Reparo Wi-Fi', '2025-07-09', '19:19:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 649.00, 0.00, 0.00, NULL, 1),
(10084, 1, 1, NULL, NULL, 'Nathalia Campos', '34928281241', '33732604978', NULL, 'Moto G20', 'Conector de carga', '2025-09-04', '03:10:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 423.50, 0.00, 0.00, 0.00, NULL, 1),
(10085, 1, 1, NULL, NULL, 'Luana Ribeiro', '44992814225', '61886832889', NULL, 'Moto G50', 'Aplicação de película', '2025-08-01', '11:32:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 692.09, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10086, 1, 1, NULL, NULL, 'Yasmin Duarte', '69966158007', '08514225962', NULL, 'Moto G10', 'Lente da câmera', '2025-07-06', '08:55:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 18.08, 58.28, 0.00, 148.00, 0.00, 0.00, NULL, 1),
(10087, 1, 1, NULL, NULL, 'Kleber Santana', '43952819320', '87274099055', NULL, 'iPhone 12', 'Recuperação de software', '2025-08-28', '14:45:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 1058.67, 426.99, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10088, 1, 1, NULL, NULL, 'Larissa Rezende', '30923269898', '23205944912', NULL, 'Moto G20', 'Tampa traseira', '2025-08-04', '03:39:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 583.81, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10089, 1, 1, NULL, NULL, 'Valéria Dias', '19986956299', '77910840090', NULL, 'Redmi Note 8', 'Lente da câmera', '2025-08-26', '07:29:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 275.20, 0.00, 880.79, 0.00, 0.00, 0.00, NULL, 1),
(10090, 1, 1, NULL, NULL, 'Hugo Rezende', '76953202512', '73193310222', NULL, 'Samsung S10', 'Reparo Wi-Fi', '2025-08-07', '04:58:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 295.52, 0.00, 0.00, 266.00, 0.00, 0.00, NULL, 1),
(10091, 1, 1, NULL, NULL, 'Maurício Torres', '90959666224', '71857058962', NULL, 'Poco X3', 'Tampa traseira', '2025-10-09', '08:28:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 377.58, 31.18, 314.00, 0.00, 0.00, NULL, 1),
(10092, 1, 1, NULL, NULL, 'Matheus Araújo', '87999235086', '73521229749', NULL, 'Samsung S21', 'Substituição flex power', '2025-10-19', '18:16:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 586.37, 81.26, 0.00, 504.00, 0.00, 0.00, NULL, 1),
(10093, 1, 1, NULL, NULL, 'Wellington Silva', '11982422392', '19301481423', NULL, 'Redmi Note 8', 'Aplicação de película', '2025-10-20', '11:09:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 104.74, 0.00, 1290.00, 0.00, 0.00, NULL, 1),
(10094, 1, 1, NULL, NULL, 'Yasmin Duarte', '99958475588', '53901467348', NULL, 'Redmi Note 10', 'Alto-falante', '2025-09-13', '07:37:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 25.46, 1454.44, 0.00, 0.00, 0.00, NULL, 1),
(10095, 1, 1, NULL, NULL, 'Letícia Carvalho', '24964539122', '37129045834', NULL, 'Samsung A32', 'Recuperação de software', '2025-09-29', '18:21:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 345.22, 0.00, 0.00, 0.00, NULL, 1),
(10096, 1, 1, NULL, NULL, 'Fabio Fernandes', '80945213898', '26391521764', NULL, 'Samsung S21', 'Limpeza interna', '2025-08-14', '15:54:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 207.37, 0.00, 0.00, 1208.00, 0.00, 0.00, NULL, 1),
(10097, 1, 1, NULL, NULL, 'Nicole Siqueira', '35908741744', '08743716647', NULL, 'iPhone 13', 'Reparo Wi-Fi', '2025-10-05', '22:10:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 300.56, 0.00, 752.00, 0.00, 0.00, NULL, 1),
(10098, 1, 1, NULL, NULL, 'Bruna Santos', '51989206992', '80512766371', NULL, 'Realme 7', 'Substituição gaveta SIM', '2025-08-09', '04:00:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 869.00, 0.00, 0.00, NULL, 1),
(10099, 1, 1, NULL, NULL, 'Pamela Ferreira', '80924675407', '93745081976', NULL, 'Asus Zenfone 6', 'Reparo Wi-Fi', '2025-10-25', '10:56:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 385.65, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10100, 1, 1, NULL, NULL, 'Luana Ribeiro', '55958827328', '30415342999', NULL, 'Asus Zenfone 6', 'Câmera traseira', '2025-07-22', '00:12:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 525.65, 20.70, 50.00, 0.00, 0.00, NULL, 1),
(10101, 1, 1, NULL, NULL, 'Paulo César', '89990079332', '82668897185', NULL, 'iPhone XR', 'Microfone', '2025-10-05', '19:59:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 1002.49, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10102, 1, 1, NULL, NULL, 'Camila Rocha', '71958684137', '30793235326', NULL, 'Poco X3', 'Substituição flex power', '2025-10-24', '08:53:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 322.73, 0.00, 0.00, 469.00, 0.00, 0.00, NULL, 1),
(10103, 1, 1, NULL, NULL, 'Ana Paula Silva', '41954470322', '97142770357', NULL, 'Nokia 5.3', 'Lente da câmera', '2025-09-15', '10:37:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 403.10, 707.23, 0.00, 0.00, 0.00, NULL, 1),
(10104, 1, 1, NULL, NULL, 'Anderson Brito', '73902593430', '20499135018', NULL, 'Samsung A20', 'Substituição flex power', '2025-08-17', '13:35:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 387.60, 0.00, 0.00, 314.00, 0.00, 0.00, NULL, 1),
(10105, 1, 1, NULL, NULL, 'Queila Moraes', '41975220498', '15585606605', NULL, 'Realme 7', 'Lente da câmera', '2025-09-25', '07:29:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 490.73, 349.32, 492.00, 0.00, 0.00, NULL, 1),
(10106, 1, 1, NULL, NULL, 'Otávio Prado', '42908604490', '51865203766', NULL, 'Moto G50', 'Troca de carcaça', '2025-07-20', '01:49:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 287.10, 0.00, 365.89, 77.00, 0.00, 0.00, NULL, 1),
(10107, 1, 1, NULL, NULL, 'Isabela Monteiro', '40948666227', '03272851921', NULL, 'Nokia 5.3', 'Câmera traseira', '2025-07-30', '20:49:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 1120.09, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10108, 1, 1, NULL, NULL, 'Bruna Santos', '50984516600', '27616336664', NULL, 'Samsung S21', 'Câmera frontal', '2025-08-16', '07:10:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 2.82, 38.30, 797.50, 0.00, 0.00, 0.00, NULL, 1),
(10109, 1, 1, NULL, NULL, 'Mariana Oliveira', '90938263422', '63753872345', NULL, 'Redmi Note 8', 'Microfone', '2025-10-18', '09:51:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 95.18, 117.38, 125.03, 0.00, 0.00, 0.00, NULL, 1),
(10110, 1, 1, NULL, NULL, 'Mariana Oliveira', '30905970127', '73797308887', NULL, 'Redmi Note 10', 'Atualização de sistema', '2025-08-09', '16:48:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 548.52, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10111, 1, 1, NULL, NULL, 'Patrícia Lima', '94925913636', '56431205220', NULL, 'Poco X3', 'Atualização de sistema', '2025-10-26', '10:04:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 314.95, 7.45, 226.00, 0.00, 0.00, NULL, 1),
(10112, 1, 1, NULL, NULL, 'Larissa Rezende', '87913149915', '49139708115', NULL, 'Samsung S10', 'Troca de bateria', '2025-10-22', '11:51:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 1300.16, 0.00, 0.00, 0.00, NULL, 1),
(10113, 1, 1, NULL, NULL, 'Elaine Alves', '99948011440', '25687270794', NULL, 'Poco X3', 'Substituição flex power', '2025-10-24', '15:48:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 135.79, 0.00, 513.20, 133.00, 0.00, 0.00, NULL, 1),
(10114, 1, 1, NULL, NULL, 'Aline Souza', '29968856383', '89085054100', NULL, 'Redmi Note 10', 'Substituição gaveta SIM', '2025-08-08', '12:57:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 966.67, 0.00, 0.00, 0.00, NULL, 1),
(10115, 1, 1, NULL, NULL, 'Yasmin Duarte', '85947647671', '58492810364', NULL, 'Realme 7', 'Aplicação de película', '2025-10-11', '04:46:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 579.36, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10116, 1, 1, NULL, NULL, 'Gustavo Nunes', '98990993910', '94439502165', NULL, 'Redmi Note 10', 'Conector de carga', '2025-09-04', '17:19:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 122.35, 350.88, 969.13, 0.00, 0.00, 0.00, NULL, 1),
(10117, 1, 1, NULL, NULL, 'Letícia Carvalho', '28951806587', '28132883027', NULL, 'Moto G50', 'Tampa traseira', '2025-09-04', '12:56:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 543.40, 239.58, 486.00, 0.00, 0.00, NULL, 1),
(10118, 1, 1, NULL, NULL, 'Hugo Rezende', '89996174455', '35588302801', NULL, 'iPhone 11', 'Troca de carcaça', '2025-07-02', '12:14:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 261.87, 0.00, 0.00, 0.00, NULL, 1),
(10119, 1, 1, NULL, NULL, 'Paulo César', '99956585010', '23906383064', NULL, 'Asus Zenfone 6', 'Substituição flex power', '2025-08-29', '12:02:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 1456.85, 0.00, 0.00, 0.00, NULL, 1),
(10120, 1, 1, NULL, NULL, 'Sabrina Correia', '18970288515', '66983656104', NULL, 'Redmi Note 10', 'Câmera frontal', '2025-07-12', '22:50:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 272.71, 178.75, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10121, 1, 1, NULL, NULL, 'Juliana Prado', '84910370969', '01950052656', NULL, 'iPhone 11', 'Atualização de sistema', '2025-10-24', '02:04:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 1172.63, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10122, 1, 1, NULL, NULL, 'Matheus Araújo', '72964884911', '36544281314', NULL, 'Redmi Note 8', 'Troca de bateria', '2025-07-09', '10:42:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 168.61, 156.86, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10123, 1, 1, NULL, NULL, 'Wellington Silva', '80965613612', '03588571858', NULL, 'Realme 7', 'Troca de tela', '2025-09-03', '18:27:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 947.00, 0.00, 0.00, NULL, 1),
(10124, 1, 1, NULL, NULL, 'Gabriela Ramos', '78915831909', '03274987199', NULL, 'Realme 7', 'Alto-falante', '2025-08-24', '04:35:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 1463.57, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10125, 1, 1, NULL, NULL, 'Thiago Martins', '85951710543', '90477044113', NULL, 'Poco X3', 'Substituição gaveta SIM', '2025-07-23', '22:51:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 1151.75, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10126, 1, 1, NULL, NULL, 'Anderson Brito', '58979163158', '20307511671', NULL, 'Asus Zenfone 6', 'Substituição flex sub', '2025-07-06', '07:50:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 528.81, 0.00, 0.00, 0.00, NULL, 1),
(10127, 1, 1, NULL, NULL, 'Larissa Rezende', '88992998167', '97966125992', NULL, 'iPhone 13', 'Aplicação de película', '2025-09-09', '00:54:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 74.04, 184.73, 16.00, 0.00, 0.00, NULL, 1),
(10128, 1, 1, NULL, NULL, 'Pamela Ferreira', '58965891657', '06341864316', NULL, 'Samsung S21', 'Substituição flex sub', '2025-09-25', '12:28:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 452.07, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10129, 1, 1, NULL, NULL, 'Henrique Duarte', '51993982332', '34610190022', NULL, 'Samsung A20', 'Substituição gaveta SIM', '2025-07-22', '22:32:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 593.27, 0.00, 0.00, 898.00, 0.00, 0.00, NULL, 1),
(10130, 1, 1, NULL, NULL, 'Daniela Pires', '84955321129', '53939459552', NULL, 'Moto G20', 'Microfone', '2025-09-24', '10:10:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 1318.55, 0.00, 0.00, 0.00, NULL, 1),
(10131, 1, 1, NULL, NULL, 'Isabela Monteiro', '69963683886', '58157754663', NULL, 'iPhone 11', 'Troca de bateria', '2025-08-28', '03:55:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 774.77, 0.00, 0.00, 0.00, NULL, 1),
(10132, 1, 1, NULL, NULL, 'Nicole Siqueira', '73905082375', '06700485893', NULL, 'Samsung S10', 'Aplicação de película', '2025-09-16', '12:29:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 338.95, 95.45, 726.00, 0.00, 0.00, NULL, 1),
(10133, 1, 1, NULL, NULL, 'Wellington Silva', '79941684490', '97730451086', NULL, 'Moto G10', 'Câmera traseira', '2025-09-30', '03:22:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 588.41, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10134, 1, 1, NULL, NULL, 'Daniela Pires', '83908299967', '43783934059', NULL, 'Redmi Note 10', 'Limpeza interna', '2025-09-27', '10:42:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 878.04, 504.00, 0.00, 0.00, NULL, 1),
(10135, 1, 1, NULL, NULL, 'Rodrigo Barros', '92938018513', '24822353261', NULL, 'iPhone XR', 'Aplicação de película', '2025-07-24', '10:35:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 1475.84, 0.00, 0.00, 0.00, NULL, 1),
(10136, 1, 1, NULL, NULL, 'Nathalia Campos', '30905614089', '69401723856', NULL, 'iPhone 12', 'Reparo Wi-Fi', '2025-10-29', '18:34:00', '2025-10-31 09:17:16', NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 165.00, 100.00, 10.00, 40.00, 15.00, 0.00, 0.00, 'pix+dinheiro+credito+debito', 1),
(10137, 1, 1, NULL, NULL, 'Aline Souza', '78940982055', '94706974925', NULL, 'Samsung S21', 'Troca de bateria', '2025-09-25', '00:02:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 856.77, 0.00, 4.90, 0.00, 0.00, 0.00, NULL, 1),
(10138, 1, 1, NULL, NULL, 'Sabrina Correia', '58986558930', '75324881229', NULL, 'Nokia 5.3', 'Recuperação de software', '2025-07-12', '03:32:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 526.59, 0.00, 958.00, 0.00, 0.00, NULL, 1),
(10139, 1, 1, NULL, NULL, 'Paulo César', '23932193615', '06216937844', NULL, 'Redmi Note 10', 'Substituição gaveta SIM', '2025-09-26', '11:30:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 2.33, 333.63, 3.00, 0.00, 0.00, NULL, 1),
(10140, 1, 1, NULL, NULL, 'Fabio Fernandes', '56978554580', '76040832672', NULL, 'Moto G10', 'Troca de tela', '2025-07-02', '19:05:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 1118.53, 0.00, 69.00, 0.00, 0.00, NULL, 1),
(10141, 1, 1, NULL, NULL, 'Otávio Prado', '26998769566', '49888220820', NULL, 'Moto G20', 'Atualização de sistema', '2025-10-26', '05:12:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 224.50, 322.36, 0.00, 0.00, 0.00, NULL, 1),
(10142, 1, 1, NULL, NULL, 'Zé Roberto', '35922921671', '46376410597', NULL, 'Moto G50', 'Limpeza interna', '2025-09-12', '21:53:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 978.26, 115.00, 0.00, 0.00, NULL, 1),
(10143, 1, 1, NULL, NULL, 'Henrique Duarte', '46903384744', '95781538531', NULL, 'Redmi Note 8', 'Aplicação de película', '2025-07-15', '13:02:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 266.21, 0.00, 0.00, 424.00, 0.00, 0.00, NULL, 1),
(10144, 1, 1, NULL, NULL, 'Nicole Siqueira', '48968150568', '20529069912', NULL, 'Samsung S21', 'Alto-falante', '2025-10-26', '02:31:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 1175.34, 0.00, 0.00, 164.00, 0.00, 0.00, NULL, 1),
(10145, 1, 1, NULL, NULL, 'Ana Paula Silva', '88918161446', '06333346800', NULL, 'iPhone 12', 'Câmera frontal', '2025-07-18', '17:59:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 328.73, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10146, 1, 1, NULL, NULL, 'Renan Tavares', '91918646172', '96185836240', NULL, 'Moto G50', 'Reparo Wi-Fi', '2025-09-19', '13:41:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 66.89, 121.03, 0.00, 364.00, 0.00, 0.00, NULL, 1),
(10147, 1, 1, NULL, NULL, 'Larissa Rezende', '79976994136', '67148349570', NULL, 'Nokia 5.3', 'Troca de bateria', '2025-10-13', '00:08:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 1385.56, 0.00, 0.00, 0.00, NULL, 1),
(10148, 1, 1, NULL, NULL, 'Yasmin Duarte', '15956794537', '18884436528', NULL, 'Asus Zenfone 6', 'Aplicação de película', '2025-09-06', '09:01:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 125.44, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10149, 1, 1, NULL, NULL, 'Zé Roberto', '66982895917', '35151073231', NULL, 'Moto G50', 'Limpeza interna', '2025-09-04', '14:31:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 200.25, 63.00, 0.00, 0.00, NULL, 1),
(10150, 1, 1, NULL, NULL, 'Fabio Fernandes', '26906258479', '02587989605', NULL, 'iPhone XR', 'Aplicação de película', '2025-10-21', '02:36:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 1012.00, 0.00, 0.00, NULL, 1),
(10151, 1, 1, NULL, NULL, 'Aline Souza', '53927134048', '89532809508', NULL, 'Redmi Note 8', 'Lente da câmera', '2025-09-12', '15:39:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 288.05, 221.00, 0.00, 0.00, NULL, 1),
(10152, 1, 1, NULL, NULL, 'Elaine Alves', '65940298970', '42929545599', NULL, 'Moto G50', 'Conector de carga', '2025-07-15', '21:39:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 1318.22, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10153, 1, 1, NULL, NULL, 'Matheus Araújo', '99929288620', '97671813303', NULL, 'Moto G10', 'Aplicação de película', '2025-08-18', '20:04:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 20.65, 175.25, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10154, 1, 1, NULL, NULL, 'Yasmin Duarte', '39900237009', '22233665690', NULL, 'Samsung A32', 'Higienização geral', '2025-09-05', '07:00:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 11.43, 159.32, 422.49, 0.00, 0.00, 0.00, NULL, 1),
(10155, 1, 1, NULL, NULL, 'Juliana Prado', '20906059442', '40430668728', NULL, 'iPhone XR', 'Recuperação de software', '2025-08-30', '03:50:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 949.31, 0.00, 63.38, 417.00, 0.00, 0.00, NULL, 1);
INSERT INTO `ordens_servico` (`id`, `tenant_id`, `shop_id`, `responsavel_id`, `client_id`, `nome`, `telefone`, `cpf`, `endereco`, `modelo`, `servico`, `data_entrada`, `hora_entrada`, `data_conclusao`, `senha_padrao`, `senha_escrita`, `pagamento_tipo`, `status`, `observacao`, `pdf_path`, `criado_em`, `atualizado_em`, `valor_total`, `valor_pix`, `valor_dinheiro`, `valor_credito`, `valor_debito`, `valor_dinheiro_pix`, `valor_cartao`, `metodo_pagamento`, `pago`) VALUES
(10156, 1, 1, NULL, NULL, 'Zé Roberto', '79931325374', '44522449866', NULL, 'iPhone 13', 'Tampa traseira', '2025-09-04', '17:57:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 1285.50, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10157, 1, 1, NULL, NULL, 'Gabriela Ramos', '38911335788', '10159201712', NULL, 'iPhone XR', 'Câmera traseira', '2025-07-26', '11:57:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 71.27, 10.80, 0.00, 7.00, 0.00, 0.00, NULL, 1),
(10158, 1, 1, NULL, NULL, 'Kleber Santana', '57917590569', '30281898702', NULL, 'iPhone XR', 'Câmera frontal', '2025-08-14', '20:09:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 1014.95, 0.00, 0.00, 0.00, NULL, 1),
(10159, 1, 1, NULL, NULL, 'Letícia Carvalho', '49939372375', '01446503800', NULL, 'Redmi Note 8', 'Troca de carcaça', '2025-10-11', '19:40:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 1098.81, 323.00, 0.00, 0.00, NULL, 1),
(10160, 1, 1, NULL, NULL, 'Kleber Santana', '70917164634', '98060559031', NULL, 'iPhone 12', 'Câmera traseira', '2025-08-22', '11:11:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 34.68, 249.65, 38.29, 0.00, 0.00, 0.00, NULL, 1),
(10161, 1, 1, NULL, NULL, 'Aline Souza', '48957023047', '50829191704', NULL, 'Poco X3', 'Microfone', '2025-10-10', '21:10:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 215.41, 166.46, 0.00, 848.00, 0.00, 0.00, NULL, 1),
(10162, 1, 1, NULL, NULL, 'Tatiane Nogueira', '41946767662', '23857297030', NULL, 'iPhone 13', 'Troca de tela', '2025-09-23', '01:42:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 532.00, 0.00, 0.00, NULL, 1),
(10163, 1, 1, NULL, NULL, 'Hugo Rezende', '38956501829', '37810851685', NULL, 'Realme 7', 'Atualização de sistema', '2025-10-13', '00:56:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 608.97, 272.70, 538.26, 0.00, 0.00, 0.00, NULL, 1),
(10164, 1, 1, NULL, NULL, 'Bruna Santos', '82981999963', '06282949207', NULL, 'Samsung A20', 'Câmera traseira', '2025-09-24', '02:51:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 781.58, 0.00, 0.00, 661.00, 0.00, 0.00, NULL, 1),
(10165, 1, 1, NULL, NULL, 'Rodrigo Barros', '70934315736', '70559250852', NULL, 'iPhone 12', 'Microfone', '2025-08-17', '14:18:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 743.14, 702.57, 0.00, 0.00, 0.00, NULL, 1),
(10166, 1, 1, NULL, NULL, 'Gustavo Nunes', '47968942155', '89080842177', NULL, 'iPhone 11', 'Troca de tela', '2025-07-26', '13:22:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 9.94, 0.00, 147.37, 0.00, 0.00, 0.00, NULL, 1),
(10167, 1, 1, NULL, NULL, 'Ana Paula Silva', '68985250004', '76500933349', NULL, 'Realme 7', 'Substituição flex power', '2025-07-09', '22:35:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 562.30, 350.78, 0.00, 0.00, 0.00, NULL, 1),
(10168, 1, 1, NULL, NULL, 'Renan Tavares', '58974353100', '48155235684', NULL, 'Samsung S10', 'Tampa traseira', '2025-07-21', '17:33:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 506.45, 364.87, 153.56, 0.00, 0.00, 0.00, NULL, 1),
(10169, 1, 1, NULL, NULL, 'Gabriela Ramos', '20991902575', '70183860450', NULL, 'Moto G50', 'Tampa traseira', '2025-09-22', '21:36:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 162.43, 885.90, 0.00, 0.00, 0.00, NULL, 1),
(10170, 1, 1, NULL, NULL, 'Felipe Teixeira', '77995786776', '94475355655', NULL, 'iPhone 12', 'Substituição gaveta SIM', '2025-08-24', '07:58:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 436.61, 0.00, 0.00, 0.00, NULL, 1),
(10171, 1, 1, NULL, NULL, 'Aline Souza', '78920995177', '04353824080', NULL, 'Redmi Note 8', 'Atualização de sistema', '2025-07-19', '09:17:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 503.53, 0.00, 741.00, 0.00, 0.00, NULL, 1),
(10172, 1, 1, NULL, NULL, 'Renan Tavares', '41958355211', '20447470460', NULL, 'Realme 7', 'Alto-falante', '2025-07-08', '08:31:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 285.31, 51.92, 0.00, 0.00, 0.00, NULL, 1),
(10173, 1, 1, NULL, NULL, 'Maurício Torres', '66947779142', '67786048251', NULL, 'Samsung A32', 'Conector de carga', '2025-08-23', '07:11:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 708.55, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10174, 1, 1, NULL, NULL, 'Zé Roberto', '71914912991', '93555092072', NULL, 'Samsung A20', 'Câmera traseira', '2025-09-05', '07:39:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 147.58, 156.25, 0.00, 0.00, 0.00, NULL, 1),
(10175, 1, 1, NULL, NULL, 'Mariana Oliveira', '81968467361', '82142717551', NULL, 'Asus Zenfone 6', 'Troca de carcaça', '2025-09-25', '05:30:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 10.82, 918.22, 546.00, 0.00, 0.00, NULL, 1),
(10176, 1, 1, NULL, NULL, 'Patrícia Lima', '45953990479', '12208038876', NULL, 'iPhone 11', 'Tampa traseira', '2025-07-06', '01:27:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 506.11, 363.54, 0.00, 0.00, 0.00, NULL, 1),
(10177, 1, 1, NULL, NULL, 'Rodrigo Barros', '49950071635', '72767058849', NULL, 'Moto G50', 'Troca de carcaça', '2025-09-15', '17:22:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 1279.61, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10178, 1, 1, NULL, NULL, 'Vinícius Moreira', '21967787571', '27682193486', NULL, 'Moto G20', 'Câmera traseira', '2025-10-19', '17:27:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 900.01, 410.15, 171.96, 0.00, 0.00, 0.00, NULL, 1),
(10179, 1, 1, NULL, NULL, 'Matheus Araújo', '23925731214', '19078632032', NULL, 'Moto G20', 'Substituição flex sub', '2025-09-08', '11:03:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 116.71, 738.50, 0.00, 0.00, 0.00, NULL, 1),
(10180, 1, 1, NULL, NULL, 'Pedro Almeida', '34996756575', '18938348809', NULL, 'Moto G10', 'Reparo Wi-Fi', '2025-09-26', '03:04:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 286.13, 0.00, 0.00, 202.00, 0.00, 0.00, NULL, 1),
(10181, 1, 1, NULL, NULL, 'Kleber Santana', '17908605966', '44048413852', NULL, 'iPhone XR', 'Microfone', '2025-09-14', '11:14:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 3.97, 0.00, 48.29, 438.00, 0.00, 0.00, NULL, 1),
(10182, 1, 1, NULL, NULL, 'Henrique Duarte', '82971318733', '62555085683', NULL, 'Asus Zenfone 6', 'Microfone', '2025-10-07', '16:40:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 572.42, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10183, 1, 1, NULL, NULL, 'Renan Tavares', '54903604920', '04100053827', NULL, 'Samsung S21', 'Limpeza interna', '2025-08-08', '12:48:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 137.92, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10184, 1, 1, NULL, NULL, 'Renan Tavares', '94944997631', '61775678719', NULL, 'iPhone 12', 'Microfone', '2025-10-04', '22:23:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 77.59, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10185, 1, 1, NULL, NULL, 'Wellington Silva', '49946111791', '62197377771', NULL, 'iPhone 11', 'Tampa traseira', '2025-08-25', '20:17:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 1088.97, 0.00, 0.00, 0.00, NULL, 1),
(10186, 1, 1, NULL, NULL, 'Ingrid Falcão', '61909547453', '85941418522', NULL, 'Moto G50', 'Lente da câmera', '2025-07-15', '22:00:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 95.67, 72.88, 0.00, 52.00, 0.00, 0.00, NULL, 1),
(10187, 1, 1, NULL, NULL, 'Uelinton Moraes', '61935469752', '29111174181', NULL, 'iPhone 13', 'Limpeza interna', '2025-10-04', '03:20:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 391.38, 361.75, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10188, 1, 1, NULL, NULL, 'Sabrina Correia', '95984226503', '29322336051', NULL, 'Samsung A20', 'Conector de carga', '2025-09-06', '11:58:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 1089.53, 0.00, 0.00, 0.00, NULL, 1),
(10189, 1, 1, NULL, NULL, 'Ingrid Falcão', '61909578155', '33960339677', NULL, 'Redmi Note 10', 'Substituição flex power', '2025-09-08', '14:52:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 194.07, 941.10, 24.00, 0.00, 0.00, NULL, 1),
(10190, 1, 1, NULL, NULL, 'Pedro Almeida', '45911627870', '62739200696', NULL, 'Samsung A32', 'Reparo Wi-Fi', '2025-08-13', '11:02:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 888.89, 136.18, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10191, 1, 1, NULL, NULL, 'Daniela Pires', '35960138932', '65983979284', NULL, 'Samsung S21', 'Substituição flex sub', '2025-10-08', '08:01:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 900.00, 0.00, 0.00, NULL, 1),
(10192, 1, 1, NULL, NULL, 'João Lucas', '34918101042', '23973907576', NULL, 'Samsung S10', 'Câmera frontal', '2025-07-20', '00:40:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 1000.33, 202.15, 46.00, 0.00, 0.00, NULL, 1),
(10193, 1, 1, NULL, NULL, 'Aline Souza', '55941930680', '95295104705', NULL, 'Samsung A20', 'Lente da câmera', '2025-08-15', '06:56:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 272.87, 0.00, 843.00, 0.00, 0.00, NULL, 1),
(10194, 1, 1, NULL, NULL, 'Valéria Dias', '71946469428', '99496171584', NULL, 'Poco X3', 'Câmera frontal', '2025-09-15', '10:27:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 1055.56, 0.00, 260.23, 0.00, 0.00, 0.00, NULL, 1),
(10195, 1, 1, NULL, NULL, 'Henrique Duarte', '79997340467', '42512897377', NULL, 'Nokia 5.3', 'Substituição gaveta SIM', '2025-08-15', '02:39:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 1285.19, 139.00, 0.00, 0.00, NULL, 1),
(10196, 1, 1, NULL, NULL, 'Nathalia Campos', '44907169457', '22863134322', NULL, 'Redmi Note 10', 'Conector de carga', '2025-09-07', '07:42:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 29.39, 0.00, 105.73, 749.00, 0.00, 0.00, NULL, 1),
(10197, 1, 1, NULL, NULL, 'Isabela Monteiro', '96996075309', '20614421515', NULL, 'Moto G20', 'Microfone', '2025-07-24', '22:11:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 21.75, 0.00, 446.38, 173.00, 0.00, 0.00, NULL, 1),
(10198, 1, 1, NULL, NULL, 'Patrícia Lima', '35901225168', '19979082431', NULL, 'Samsung A20', 'Câmera traseira', '2025-08-05', '19:06:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 341.04, 37.50, 0.00, 614.00, 0.00, 0.00, NULL, 1),
(10199, 1, 1, NULL, NULL, 'Valéria Dias', '63939725666', '45804873333', NULL, 'Moto G20', 'Substituição gaveta SIM', '2025-09-12', '00:03:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 596.88, 0.00, 0.00, 902.00, 0.00, 0.00, NULL, 1),
(10200, 1, 1, NULL, NULL, 'Fabio Fernandes', '15964436790', '40588977042', NULL, 'iPhone 12', 'Troca de tela', '2025-07-28', '01:21:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 196.87, 0.00, 263.00, 0.00, 0.00, NULL, 1),
(10201, 1, 1, NULL, NULL, 'Letícia Carvalho', '97983708033', '71531264386', NULL, 'Samsung A32', 'Aplicação de película', '2025-08-17', '19:12:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 487.35, 528.67, 52.00, 0.00, 0.00, NULL, 1),
(10202, 1, 1, NULL, NULL, 'Paulo César', '21966963825', '89803681095', NULL, 'Moto G20', 'Limpeza interna', '2025-08-23', '02:30:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 8.32, 281.71, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10203, 1, 1, NULL, NULL, 'Gabriela Ramos', '60924831349', '70258919580', NULL, 'Poco X3', 'Conector de carga', '2025-08-09', '18:37:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 282.99, 0.00, 0.00, 573.00, 0.00, 0.00, NULL, 1),
(10204, 1, 1, NULL, NULL, 'Pamela Ferreira', '70956829318', '41845314875', NULL, 'Asus Zenfone 6', 'Higienização geral', '2025-07-20', '12:16:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 439.12, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10205, 1, 1, NULL, NULL, 'Sabrina Correia', '42975069010', '31294412322', NULL, 'Samsung A32', 'Troca de carcaça', '2025-07-29', '13:23:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 489.84, 14.92, 236.94, 0.00, 0.00, 0.00, NULL, 1),
(10206, 1, 1, NULL, NULL, 'Carla Freitas', '86911749043', '11753090440', NULL, 'iPhone 12', 'Substituição flex sub', '2025-09-24', '16:20:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 52.31, 344.33, 490.00, 0.00, 0.00, NULL, 1),
(10207, 1, 1, NULL, NULL, 'Paulo César', '94900421944', '44677337838', NULL, 'Asus Zenfone 6', 'Troca de carcaça', '2025-08-12', '01:20:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 389.00, 0.00, 0.00, NULL, 1),
(10208, 1, 1, NULL, NULL, 'Henrique Duarte', '40937259824', '24362216219', NULL, 'iPhone 12', 'Alto-falante', '2025-09-05', '00:52:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 1155.11, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10209, 1, 1, NULL, NULL, 'Daniela Pires', '44944374456', '26511829867', NULL, 'Redmi Note 10', 'Substituição flex power', '2025-07-07', '21:20:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 204.97, 749.21, 376.00, 0.00, 0.00, NULL, 1),
(10210, 1, 1, NULL, NULL, 'Zé Roberto', '52911119357', '38229820171', NULL, 'iPhone 12', 'Atualização de sistema', '2025-10-19', '17:21:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 29.97, 21.82, 113.00, 0.00, 0.00, NULL, 1),
(10211, 1, 1, NULL, NULL, 'Fabio Fernandes', '11929344620', '69399454766', NULL, 'Redmi Note 10', 'Limpeza interna', '2025-10-09', '13:25:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 54.63, 13.50, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10212, 1, 1, NULL, NULL, 'Gabriela Ramos', '68973686165', '58931445424', NULL, 'Poco X3', 'Tampa traseira', '2025-08-11', '15:19:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 259.33, 0.00, 399.00, 0.00, 0.00, NULL, 1),
(10213, 1, 1, NULL, NULL, 'Pamela Ferreira', '94941750089', '20298832400', NULL, 'Moto G20', 'Câmera frontal', '2025-08-22', '17:03:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 4.67, 1.63, 70.35, 0.00, 0.00, 0.00, NULL, 1),
(10214, 1, 1, NULL, NULL, 'Felipe Teixeira', '71920151887', '81198247174', NULL, 'Samsung S10', 'Substituição gaveta SIM', '2025-10-25', '10:38:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:15:43', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 361.29, 681.00, 0.00, 0.00, NULL, 1),
(10215, 1, 1, NULL, NULL, 'Rafael Costa', '53969228169', '91868896862', NULL, 'Moto G10', 'Tampa traseira', '2025-08-24', '23:37:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:02', '2025-11-07 13:31:39', 0.00, 42.96, 38.56, 43.89, 0.00, 0.00, 0.00, NULL, 1),
(10216, 1, 1, NULL, NULL, 'Uelinton Moraes', '23936389350', '36570076738', NULL, 'Moto G20', 'Recuperação de software', '2025-07-28', '01:17:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:02', '2025-11-07 13:31:39', 0.00, 732.41, 175.69, 0.00, 173.00, 0.00, 0.00, NULL, 1),
(10217, 1, 1, NULL, NULL, 'Anderson Brito', '34938423801', '00806404824', NULL, 'Redmi Note 10', 'Substituição flex power', '2025-09-26', '20:59:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:02', '2025-11-07 13:31:39', 0.00, 111.22, 250.78, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10218, 1, 1, NULL, NULL, 'Anderson Brito', '87990306846', '91477782842', NULL, 'Samsung S10', 'Substituição flex power', '2025-10-25', '15:31:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:02', '2025-11-07 13:31:39', 0.00, 1403.74, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10219, 1, 1, NULL, NULL, 'Felipe Teixeira', '81928035291', '19728227727', NULL, 'Realme 7', 'Troca de bateria', '2025-07-20', '23:17:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:02', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 117.00, 0.00, 0.00, NULL, 1),
(10220, 1, 1, NULL, NULL, 'Luana Ribeiro', '21905760947', '57570311231', NULL, 'Samsung A32', 'Aplicação de película', '2025-09-05', '01:33:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:02', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 157.97, 0.00, 0.00, 0.00, NULL, 1),
(10221, 1, 1, NULL, NULL, 'Daniela Pires', '49914352589', '70898217788', NULL, 'Samsung A32', 'Câmera traseira', '2025-09-03', '23:20:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:02', '2025-11-07 13:31:39', 0.00, 598.44, 485.61, 0.00, 9.00, 0.00, 0.00, NULL, 1),
(10222, 1, 1, NULL, NULL, 'João Lucas', '66922651949', '47056943205', NULL, 'Samsung S21', 'Limpeza interna', '2025-07-23', '21:55:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:02', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 230.67, 0.00, 0.00, 0.00, NULL, 1),
(10223, 1, 1, NULL, NULL, 'Kleber Santana', '40917310715', '85051027097', NULL, 'Samsung A32', 'Substituição gaveta SIM', '2025-07-02', '23:06:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:02', '2025-11-07 13:31:39', 0.00, 351.35, 198.93, 227.78, 0.00, 0.00, 0.00, NULL, 1),
(10224, 1, 1, NULL, NULL, 'Paulo César', '91985701891', '72091636352', NULL, 'Samsung S10', 'Higienização geral', '2025-08-21', '08:04:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:02', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 926.00, 0.00, 0.00, NULL, 1),
(10225, 1, 1, NULL, NULL, 'Mariana Oliveira', '44951064893', '57794719209', NULL, 'Moto G10', 'Aplicação de película', '2025-09-07', '04:54:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:02', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 1388.00, 0.00, 0.00, NULL, 1),
(10226, 1, 1, NULL, NULL, 'Juliana Prado', '11926398879', '83160031689', NULL, 'Moto G10', 'Recuperação de software', '2025-07-22', '02:47:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:02', '2025-11-07 13:31:39', 0.00, 160.10, 647.31, 0.00, 269.00, 0.00, 0.00, NULL, 1),
(10227, 1, 1, NULL, NULL, 'Luana Ribeiro', '66906692457', '15598227755', NULL, 'Redmi Note 8', 'Substituição flex sub', '2025-09-21', '08:44:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:02', '2025-11-07 13:31:39', 0.00, 336.12, 514.04, 0.00, 27.00, 0.00, 0.00, NULL, 1),
(10228, 1, 1, NULL, NULL, 'Yasmin Duarte', '47905161292', '11363328160', NULL, 'Asus Zenfone 6', 'Aplicação de película', '2025-08-24', '08:28:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:02', '2025-11-07 13:31:39', 0.00, 0.00, 673.44, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10229, 1, 1, NULL, NULL, 'Nicole Siqueira', '77993261783', '12821139259', NULL, 'Moto G50', 'Lente da câmera', '2025-09-17', '07:57:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:02', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 51.25, 309.00, 0.00, 0.00, NULL, 1),
(10230, 1, 1, NULL, NULL, 'Anderson Brito', '31987543653', '88826977502', NULL, 'iPhone 12', 'Conector de carga', '2025-07-20', '07:57:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:02', '2025-11-07 13:31:39', 0.00, 0.00, 44.32, 21.14, 708.00, 0.00, 0.00, NULL, 1),
(10231, 1, 1, NULL, NULL, 'Isabela Monteiro', '27903223745', '62980598085', NULL, 'Asus Zenfone 6', 'Alto-falante', '2025-09-18', '22:28:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:02', '2025-11-07 13:31:39', 0.00, 0.00, 73.43, 0.00, 71.00, 0.00, 0.00, NULL, 1),
(10232, 1, 1, NULL, NULL, 'Renan Tavares', '86981645901', '38532124395', NULL, 'iPhone 11', 'Troca de tela', '2025-10-22', '16:33:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:02', '2025-11-07 13:31:39', 0.00, 450.94, 97.49, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10233, 1, 1, NULL, NULL, 'Sabrina Correia', '40954567704', '84042652512', NULL, 'Realme 7', 'Tampa traseira', '2025-10-27', '15:55:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:02', '2025-11-07 13:31:39', 0.00, 13.71, 0.00, 283.51, 679.00, 0.00, 0.00, NULL, 1),
(10234, 1, 1, NULL, NULL, 'Valéria Dias', '50992491681', '91417202244', NULL, 'Asus Zenfone 6', 'Alto-falante', '2025-07-04', '13:54:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:02', '2025-11-07 13:31:39', 0.00, 7.38, 5.78, 118.12, 0.00, 0.00, 0.00, NULL, 1),
(10235, 1, 1, NULL, NULL, 'Ingrid Falcão', '94943818309', '88496505386', NULL, 'Redmi Note 10', 'Câmera frontal', '2025-07-24', '17:20:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:02', '2025-11-07 13:31:39', 0.00, 656.67, 0.00, 42.94, 0.00, 0.00, 0.00, NULL, 1),
(10236, 1, 1, NULL, NULL, 'Zé Roberto', '87927582679', '65643010786', NULL, 'Samsung S10', 'Tampa traseira', '2025-10-25', '00:08:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:02', '2025-11-07 13:31:39', 0.00, 38.88, 0.00, 0.00, 178.00, 0.00, 0.00, NULL, 1),
(10237, 1, 1, NULL, NULL, 'Anderson Brito', '43949418116', '88113711898', NULL, 'Samsung S21', 'Substituição flex power', '2025-08-16', '12:04:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:02', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 376.79, 0.00, 0.00, 0.00, NULL, 1),
(10238, 1, 1, NULL, NULL, 'Carla Freitas', '49988954697', '89239888380', NULL, 'Asus Zenfone 6', 'Troca de tela', '2025-09-06', '19:20:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:02', '2025-11-07 13:31:39', 0.00, 88.83, 0.00, 666.89, 0.00, 0.00, 0.00, NULL, 1),
(10239, 1, 1, NULL, NULL, 'Aline Souza', '16957549233', '37800849305', NULL, 'Moto G20', 'Substituição flex power', '2025-10-17', '19:39:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:02', '2025-11-07 13:31:39', 0.00, 0.00, 329.59, 605.09, 494.00, 0.00, 0.00, NULL, 1),
(10240, 1, 1, NULL, NULL, 'Ingrid Falcão', '11957735447', '52177754034', NULL, 'iPhone 11', 'Câmera traseira', '2025-08-05', '00:19:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:02', '2025-11-07 13:31:39', 0.00, 1209.27, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10241, 1, 1, NULL, NULL, 'Gustavo Nunes', '53923512440', '53660044293', NULL, 'Redmi Note 10', 'Recuperação de software', '2025-08-29', '04:19:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:02', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 408.33, 113.00, 0.00, 0.00, NULL, 1),
(10242, 1, 1, NULL, NULL, 'Queila Moraes', '94978228388', '93186814117', NULL, 'iPhone 13', 'Troca de tela', '2025-10-02', '11:35:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 382.06, 0.00, 0.00, 0.00, NULL, 1),
(10243, 1, 1, NULL, NULL, 'Elaine Alves', '45900185641', '52185167753', NULL, 'Moto G20', 'Substituição flex power', '2025-10-02', '11:26:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 86.00, 0.00, 0.00, NULL, 1),
(10244, 1, 1, NULL, NULL, 'Daniela Pires', '28969759437', '39570886033', NULL, 'Moto G10', 'Aplicação de película', '2025-07-04', '14:58:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 76.13, 278.76, 3.84, 0.00, 0.00, 0.00, NULL, 1),
(10245, 1, 1, NULL, NULL, 'Zé Roberto', '39967458629', '73167376294', NULL, 'Realme 7', 'Tampa traseira', '2025-09-18', '23:17:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 59.90, 32.05, 10.00, 0.00, 0.00, NULL, 1),
(10246, 1, 1, NULL, NULL, 'João Lucas', '92993106590', '12631217714', NULL, 'Asus Zenfone 6', 'Alto-falante', '2025-10-27', '12:36:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 146.59, 0.00, 14.78, 332.00, 0.00, 0.00, NULL, 1),
(10247, 1, 1, NULL, NULL, 'Nathalia Campos', '15965130095', '25224937612', NULL, 'Realme 7', 'Reparo Wi-Fi', '2025-09-14', '22:21:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 70.93, 11.31, 0.00, 872.00, 0.00, 0.00, NULL, 1),
(10248, 1, 1, NULL, NULL, 'Gustavo Nunes', '87988571584', '23680403323', NULL, 'Asus Zenfone 6', 'Higienização geral', '2025-07-11', '01:06:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 80.59, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10249, 1, 1, NULL, NULL, 'Gustavo Nunes', '54979234630', '67979432526', NULL, 'Nokia 5.3', 'Lente da câmera', '2025-08-21', '18:53:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 326.58, 261.55, 0.00, 0.00, 0.00, NULL, 1),
(10250, 1, 1, NULL, NULL, 'Otávio Prado', '91970216635', '78033936764', NULL, 'iPhone 11', 'Alto-falante', '2025-10-05', '05:31:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 19.49, 455.62, 0.00, 772.00, 0.00, 0.00, NULL, 1),
(10251, 1, 1, NULL, NULL, 'Camila Rocha', '61945891067', '45387874794', NULL, 'Asus Zenfone 6', 'Higienização geral', '2025-07-13', '13:28:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 163.93, 98.56, 0.00, 554.00, 0.00, 0.00, NULL, 1),
(10252, 1, 1, NULL, NULL, 'Letícia Carvalho', '27935650443', '51910821690', NULL, 'Realme 7', 'Lente da câmera', '2025-08-07', '14:39:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 837.79, 0.00, 461.28, 148.00, 0.00, 0.00, NULL, 1),
(10253, 1, 1, NULL, NULL, 'Anderson Brito', '61941875350', '11805546338', NULL, 'Moto G20', 'Troca de carcaça', '2025-09-02', '06:43:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 42.37, 605.97, 0.00, 361.00, 0.00, 0.00, NULL, 1),
(10254, 1, 1, NULL, NULL, 'Elaine Alves', '41979510701', '13119445241', NULL, 'iPhone XR', 'Substituição gaveta SIM', '2025-09-03', '01:35:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 1460.00, 0.00, 0.00, NULL, 1),
(10255, 1, 1, NULL, NULL, 'Pedro Almeida', '37997181579', '40913942094', NULL, 'Realme 7', 'Aplicação de película', '2025-08-05', '09:49:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 694.00, 0.00, 0.00, NULL, 1),
(10256, 1, 1, NULL, NULL, 'Queila Moraes', '97911364675', '28249049723', NULL, 'Samsung S10', 'Microfone', '2025-10-08', '13:15:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 45.97, 76.39, 9.00, 0.00, 0.00, NULL, 1),
(10257, 1, 1, NULL, NULL, 'Uelinton Moraes', '47913955450', '17006840404', NULL, 'Samsung S21', 'Microfone', '2025-10-19', '21:43:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 3.61, 70.33, 541.00, 0.00, 0.00, NULL, 1),
(10258, 1, 1, NULL, NULL, 'Thiago Martins', '29958154719', '47887825149', NULL, 'iPhone 11', 'Tampa traseira', '2025-07-14', '17:09:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 246.06, 129.37, 1111.11, 0.00, 0.00, 0.00, NULL, 1),
(10259, 1, 1, NULL, NULL, 'Luana Ribeiro', '11990632121', '03166689805', NULL, 'Moto G50', 'Alto-falante', '2025-08-09', '22:45:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 179.84, 0.00, 0.00, 698.00, 0.00, 0.00, NULL, 1),
(10260, 1, 1, NULL, NULL, 'Matheus Araújo', '39922095375', '61764757554', NULL, 'Asus Zenfone 6', 'Higienização geral', '2025-08-28', '19:30:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 522.21, 126.09, 249.00, 0.00, 0.00, NULL, 1),
(10261, 1, 1, NULL, NULL, 'Bruna Santos', '16911925927', '54324308224', NULL, 'Samsung A32', 'Conector de carga', '2025-10-29', '20:00:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 338.29, 0.00, 0.00, 474.00, 0.00, 0.00, NULL, 1),
(10262, 1, 1, NULL, NULL, 'Uelinton Moraes', '36960548031', '41841638228', NULL, 'Realme 7', 'Limpeza interna', '2025-07-05', '19:58:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 579.22, 824.75, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10263, 1, 1, NULL, NULL, 'Gustavo Nunes', '69998410028', '45456534918', NULL, 'iPhone 13', 'Câmera frontal', '2025-07-29', '16:42:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 632.62, 356.18, 0.00, 0.00, 0.00, NULL, 1),
(10264, 1, 1, NULL, NULL, 'Rafael Costa', '40946399830', '01496285316', NULL, 'iPhone XR', 'Tampa traseira', '2025-07-27', '13:16:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 934.37, 0.00, 0.00, 154.00, 0.00, 0.00, NULL, 1),
(10265, 1, 1, NULL, NULL, 'Ana Paula Silva', '21946868718', '58529335778', NULL, 'Nokia 5.3', 'Reparo Wi-Fi', '2025-08-28', '00:29:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 182.57, 0.00, 0.00, 124.00, 0.00, 0.00, NULL, 1),
(10266, 1, 1, NULL, NULL, 'Renan Tavares', '20924591639', '32957930113', NULL, 'Nokia 5.3', 'Aplicação de película', '2025-07-31', '15:32:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 1491.87, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10267, 1, 1, NULL, NULL, 'Vinícius Moreira', '13943930694', '53850752934', NULL, 'Poco X3', 'Conector de carga', '2025-08-18', '10:08:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 85.00, 0.00, 0.00, NULL, 1),
(10268, 1, 1, NULL, NULL, 'Isabela Monteiro', '32936694404', '03007239198', NULL, 'iPhone 13', 'Conector de carga', '2025-10-02', '00:16:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 144.11, 0.00, 810.25, 0.00, 0.00, 0.00, NULL, 1),
(10269, 1, 1, NULL, NULL, 'Otávio Prado', '37956162154', '99585893141', NULL, 'iPhone 13', 'Câmera traseira', '2025-07-11', '10:18:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 369.91, 0.00, 0.00, 608.00, 0.00, 0.00, NULL, 1),
(10270, 1, 1, NULL, NULL, 'Luana Ribeiro', '83991882891', '91168526660', NULL, 'Samsung A20', 'Substituição gaveta SIM', '2025-08-19', '08:40:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 20.86, 75.02, 0.00, 93.00, 0.00, 0.00, NULL, 1),
(10271, 1, 1, NULL, NULL, 'Yasmin Duarte', '23997948138', '32064121758', NULL, 'Asus Zenfone 6', 'Substituição flex power', '2025-07-20', '17:45:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 652.82, 258.94, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10272, 1, 1, NULL, NULL, 'Elaine Alves', '64981926124', '23497647518', NULL, 'iPhone 12', 'Substituição flex power', '2025-10-26', '14:49:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 805.56, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10273, 1, 1, NULL, NULL, 'Rafael Costa', '58910765582', '08708460554', NULL, 'Moto G10', 'Troca de bateria', '2025-10-17', '12:29:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 2.11, 137.24, 3.00, 0.00, 0.00, NULL, 1),
(10274, 1, 1, NULL, NULL, 'Yasmin Duarte', '77941887698', '41570452578', NULL, 'iPhone 13', 'Troca de carcaça', '2025-08-25', '16:17:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 977.81, 275.86, 52.83, 0.00, 0.00, 0.00, NULL, 1),
(10275, 1, 1, NULL, NULL, 'Valéria Dias', '35964284161', '64749271531', NULL, 'Moto G20', 'Câmera traseira', '2025-10-26', '10:00:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 1075.00, 0.00, 0.00, NULL, 1),
(10276, 1, 1, NULL, NULL, 'Letícia Carvalho', '45982438753', '52512258444', NULL, 'Nokia 5.3', 'Alto-falante', '2025-07-27', '07:30:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 119.61, 388.65, 758.00, 0.00, 0.00, NULL, 1),
(10277, 1, 1, NULL, NULL, 'Gabriela Ramos', '34971205275', '41117414884', NULL, 'Moto G20', 'Substituição flex sub', '2025-10-15', '07:38:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 1413.15, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10278, 1, 1, NULL, NULL, 'Maurício Torres', '81925889398', '70166732662', NULL, 'Moto G50', 'Substituição gaveta SIM', '2025-10-21', '16:34:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 48.84, 230.62, 93.22, 0.00, 0.00, 0.00, NULL, 1),
(10279, 1, 1, NULL, NULL, 'Queila Moraes', '52996867457', '52751970766', NULL, 'iPhone 13', 'Troca de tela', '2025-07-11', '06:01:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 157.76, 271.00, 0.00, 0.00, NULL, 1),
(10280, 1, 1, NULL, NULL, 'Isabela Monteiro', '26992967540', '12098255740', NULL, 'Moto G10', 'Alto-falante', '2025-08-22', '22:40:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 710.98, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10281, 1, 1, NULL, NULL, 'Uelinton Moraes', '13983048204', '54691300306', NULL, 'Poco X3', 'Substituição gaveta SIM', '2025-09-15', '11:38:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 372.61, 0.00, 685.00, 0.00, 0.00, NULL, 1),
(10282, 1, 1, NULL, NULL, 'Bruna Santos', '26950021955', '80368307349', NULL, 'iPhone 12', 'Lente da câmera', '2025-07-25', '10:38:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 198.00, 0.00, 0.00, NULL, 1),
(10283, 1, 1, NULL, NULL, 'Queila Moraes', '19909481437', '35376962626', NULL, 'Redmi Note 8', 'Atualização de sistema', '2025-07-16', '23:48:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 9.37, 22.68, 109.17, 0.00, 0.00, 0.00, NULL, 1),
(10284, 1, 1, NULL, NULL, 'Vinícius Moreira', '49939443379', '50473548291', NULL, 'iPhone 13', 'Conector de carga', '2025-09-26', '22:50:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 46.00, 218.66, 0.00, 36.00, 0.00, 0.00, NULL, 1),
(10285, 1, 1, NULL, NULL, 'Valéria Dias', '46942620060', '71882832384', NULL, 'Samsung A32', 'Troca de carcaça', '2025-08-26', '18:52:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 162.15, 468.12, 81.00, 0.00, 0.00, NULL, 1),
(10286, 1, 1, NULL, NULL, 'Thiago Martins', '44921530214', '91775925843', NULL, 'iPhone 13', 'Limpeza interna', '2025-08-16', '22:39:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 730.36, 0.00, 0.00, 451.00, 0.00, 0.00, NULL, 1),
(10287, 1, 1, NULL, NULL, 'Pamela Ferreira', '35947027655', '50336952024', NULL, 'iPhone 12', 'Conector de carga', '2025-07-23', '07:16:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 309.13, 536.02, 157.78, 0.00, 0.00, 0.00, NULL, 1),
(10288, 1, 1, NULL, NULL, 'Maurício Torres', '57903378638', '28891923755', NULL, 'Redmi Note 10', 'Troca de tela', '2025-09-03', '10:50:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 536.22, 0.00, 0.00, 852.00, 0.00, 0.00, NULL, 1),
(10289, 1, 1, NULL, NULL, 'Larissa Rezende', '56972243009', '10643760636', NULL, 'Samsung A20', 'Reparo Wi-Fi', '2025-10-17', '08:01:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 695.17, 0.00, 556.97, 119.00, 0.00, 0.00, NULL, 1),
(10290, 1, 1, NULL, NULL, 'Gustavo Nunes', '37996138845', '71370099207', NULL, 'Nokia 5.3', 'Câmera frontal', '2025-10-14', '17:59:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 1126.48, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10291, 1, 1, NULL, NULL, 'Otávio Prado', '25934873054', '76459099101', NULL, 'Asus Zenfone 6', 'Substituição gaveta SIM', '2025-10-27', '11:14:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 723.68, 250.19, 0.00, 0.00, 0.00, NULL, 1),
(10292, 1, 1, NULL, NULL, 'Paulo César', '85953341579', '39290489101', NULL, 'Samsung A32', 'Conector de carga', '2025-07-07', '10:20:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 1028.98, 87.69, 0.00, 0.00, 0.00, NULL, 1),
(10293, 1, 1, NULL, NULL, 'Matheus Araújo', '74942151516', '04210551532', NULL, 'iPhone 11', 'Atualização de sistema', '2025-07-06', '00:39:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 772.93, 0.00, 0.00, 298.00, 0.00, 0.00, NULL, 1),
(10294, 1, 1, NULL, NULL, 'Anderson Brito', '57913089773', '78944855173', NULL, 'iPhone XR', 'Microfone', '2025-07-26', '05:38:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 17.67, 0.00, 0.00, 45.00, 0.00, 0.00, NULL, 1),
(10295, 1, 1, NULL, NULL, 'Camila Rocha', '80950813039', '97493779267', NULL, 'Asus Zenfone 6', 'Substituição flex sub', '2025-10-03', '02:44:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 539.95, 0.00, 705.50, 0.00, 0.00, 0.00, NULL, 1),
(10296, 1, 1, NULL, NULL, 'Sabrina Correia', '12933770626', '68548320711', NULL, 'Poco X3', 'Troca de bateria', '2025-09-08', '14:03:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 717.53, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10297, 1, 1, NULL, NULL, 'Henrique Duarte', '34962724914', '92490913704', NULL, 'Poco X3', 'Conector de carga', '2025-08-09', '19:21:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 515.34, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10298, 1, 1, NULL, NULL, 'Kleber Santana', '90931184033', '17436075411', NULL, 'Moto G20', 'Câmera traseira', '2025-08-31', '17:10:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 1164.41, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10299, 1, 1, NULL, NULL, 'Larissa Rezende', '38958039185', '84838808771', NULL, 'Moto G10', 'Câmera traseira', '2025-09-27', '18:25:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 298.40, 429.13, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10300, 1, 1, NULL, NULL, 'Yasmin Duarte', '74900712119', '48095821543', NULL, 'Redmi Note 8', 'Alto-falante', '2025-08-11', '03:27:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 8.95, 27.86, 864.00, 0.00, 0.00, NULL, 1),
(10301, 1, 1, NULL, NULL, 'Felipe Teixeira', '40945998976', '69075239651', NULL, 'iPhone XR', 'Higienização geral', '2025-10-14', '18:06:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 78.59, 0.00, 190.16, 56.00, 0.00, 0.00, NULL, 1),
(10302, 1, 1, NULL, NULL, 'Fabio Fernandes', '55999281821', '46645792605', NULL, 'Nokia 5.3', 'Recuperação de software', '2025-09-05', '08:38:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 639.91, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10303, 1, 1, NULL, NULL, 'Nathalia Campos', '74929881498', '91277826628', NULL, 'Nokia 5.3', 'Limpeza interna', '2025-08-04', '16:48:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 749.17, 123.31, 544.17, 0.00, 0.00, 0.00, NULL, 1),
(10304, 1, 1, NULL, NULL, 'João Lucas', '87929532868', '34094679338', NULL, 'Samsung S10', 'Recuperação de software', '2025-08-06', '21:20:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 999.65, 281.44, 153.00, 0.00, 0.00, NULL, 1),
(10305, 1, 1, NULL, NULL, 'Hugo Rezende', '87935465056', '89599070437', NULL, 'Samsung S21', 'Substituição flex power', '2025-10-28', '16:18:00', NULL, NULL, NULL, 'nenhum', 'em_andamento', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(10306, 1, 1, NULL, NULL, 'Henrique Duarte', '80912228020', '35761900696', NULL, 'Redmi Note 10', 'Troca de bateria', '2025-07-05', '20:53:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 352.17, 3.61, 7.81, 0.00, 0.00, 0.00, NULL, 1),
(10307, 1, 1, NULL, NULL, 'Vinícius Moreira', '47999258109', '18334343060', NULL, 'Samsung S10', 'Reparo Wi-Fi', '2025-07-02', '05:04:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 598.38, 60.81, 423.00, 0.00, 0.00, NULL, 1),
(10308, 1, 1, NULL, NULL, 'Sabrina Correia', '49927701513', '43807039344', NULL, 'Redmi Note 8', 'Lente da câmera', '2025-10-27', '19:56:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 36.28, 326.52, 101.51, 0.00, 0.00, 0.00, NULL, 1),
(10309, 1, 1, NULL, NULL, 'Pedro Almeida', '16968569087', '50452106468', NULL, 'iPhone XR', 'Troca de carcaça', '2025-08-31', '20:48:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 260.13, 100.32, 0.00, 0.00, 0.00, NULL, 1),
(10310, 1, 1, NULL, NULL, 'Felipe Teixeira', '90983163157', '33871727282', NULL, 'Samsung S10', 'Substituição gaveta SIM', '2025-07-21', '13:00:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 1193.00, 0.00, 0.00, NULL, 1),
(10311, 1, 1, NULL, NULL, 'Larissa Rezende', '93981812395', '24693006471', NULL, 'Samsung S10', 'Troca de tela', '2025-08-22', '07:52:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 719.08, 0.00, 495.55, 0.00, 0.00, 0.00, NULL, 1),
(10312, 1, 1, NULL, NULL, 'Gabriela Ramos', '56954284639', '29521461015', NULL, 'Moto G10', 'Troca de tela', '2025-07-09', '16:33:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 156.77, 224.13, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10313, 1, 1, NULL, NULL, 'Anderson Brito', '57985228869', '37651022581', NULL, 'Samsung S21', 'Recuperação de software', '2025-09-16', '03:35:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 340.39, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10314, 1, 1, NULL, NULL, 'Renan Tavares', '75929456165', '61017740292', NULL, 'Moto G20', 'Aplicação de película', '2025-07-24', '13:23:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 1122.08, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10315, 1, 1, NULL, NULL, 'Patrícia Lima', '85931935879', '38922980359', NULL, 'Poco X3', 'Câmera frontal', '2025-10-16', '06:59:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 348.92, 0.00, 271.00, 0.00, 0.00, NULL, 1),
(10316, 1, 1, NULL, NULL, 'Camila Rocha', '20958237579', '35827305330', NULL, 'Moto G20', 'Alto-falante', '2025-07-13', '00:03:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 1176.03, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10317, 1, 1, NULL, NULL, 'Renan Tavares', '99927667695', '57576045375', NULL, 'iPhone XR', 'Substituição flex sub', '2025-07-20', '08:26:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 28.99, 0.00, 47.98, 433.00, 0.00, 0.00, NULL, 1),
(10318, 1, 1, NULL, NULL, 'Fabio Fernandes', '91994742649', '87935908895', NULL, 'Samsung A20', 'Substituição flex sub', '2025-09-01', '07:57:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 486.24, 174.51, 309.44, 0.00, 0.00, 0.00, NULL, 1),
(10319, 1, 1, NULL, NULL, 'Paulo César', '70931465313', '45791151873', NULL, 'Asus Zenfone 6', 'Reparo Wi-Fi', '2025-09-27', '03:23:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 246.19, 11.74, 5.00, 0.00, 0.00, NULL, 1),
(10320, 1, 1, NULL, NULL, 'Pamela Ferreira', '22922501371', '79904870143', NULL, 'Samsung A32', 'Lente da câmera', '2025-08-23', '01:51:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 127.31, 0.00, 0.00, 0.00, NULL, 1),
(10321, 1, 1, NULL, NULL, 'Luana Ribeiro', '95938151767', '10443415171', NULL, 'Asus Zenfone 6', 'Alto-falante', '2025-08-22', '12:30:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 476.50, 172.75, 0.00, 364.00, 0.00, 0.00, NULL, 1),
(10322, 1, 1, NULL, NULL, 'Ana Paula Silva', '16988841992', '99204192493', NULL, 'Moto G20', 'Tampa traseira', '2025-09-04', '21:12:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 652.92, 626.77, 0.00, 0.00, 0.00, 0.00, NULL, 1);
INSERT INTO `ordens_servico` (`id`, `tenant_id`, `shop_id`, `responsavel_id`, `client_id`, `nome`, `telefone`, `cpf`, `endereco`, `modelo`, `servico`, `data_entrada`, `hora_entrada`, `data_conclusao`, `senha_padrao`, `senha_escrita`, `pagamento_tipo`, `status`, `observacao`, `pdf_path`, `criado_em`, `atualizado_em`, `valor_total`, `valor_pix`, `valor_dinheiro`, `valor_credito`, `valor_debito`, `valor_dinheiro_pix`, `valor_cartao`, `metodo_pagamento`, `pago`) VALUES
(10323, 1, 1, NULL, NULL, 'Fabio Fernandes', '82983780490', '80152247638', NULL, 'Moto G10', 'Alto-falante', '2025-07-31', '14:58:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 36.02, 272.00, 0.00, 0.00, NULL, 1),
(10324, 1, 1, NULL, NULL, 'Fabio Fernandes', '38922840660', '86802344000', NULL, 'Nokia 5.3', 'Câmera frontal', '2025-10-20', '05:51:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 462.43, 0.00, 0.00, 73.00, 0.00, 0.00, NULL, 1),
(10325, 1, 1, NULL, NULL, 'Ingrid Falcão', '50944868640', '06410631968', NULL, 'Samsung A32', 'Substituição flex sub', '2025-10-26', '13:46:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 14.44, 202.18, 0.00, 162.00, 0.00, 0.00, NULL, 1),
(10326, 1, 1, NULL, NULL, 'Yasmin Duarte', '47945805762', '59415014083', NULL, 'Moto G20', 'Microfone', '2025-07-02', '12:40:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 211.72, 339.53, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10327, 1, 1, NULL, NULL, 'João Lucas', '20997794348', '44678057334', NULL, 'Moto G20', 'Lente da câmera', '2025-09-17', '10:41:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 821.06, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10328, 1, 1, NULL, NULL, 'Letícia Carvalho', '82983193177', '39091900501', NULL, 'Realme 7', 'Câmera frontal', '2025-10-07', '23:59:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 3.38, 487.28, 0.00, 79.00, 0.00, 0.00, NULL, 1),
(10329, 1, 1, NULL, NULL, 'Uelinton Moraes', '74938034136', '52255267698', NULL, 'iPhone 13', 'Atualização de sistema', '2025-10-19', '00:53:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 305.48, 597.82, 0.00, 45.00, 0.00, 0.00, NULL, 1),
(10330, 1, 1, NULL, NULL, 'Wellington Silva', '84999007951', '16043715416', NULL, 'Samsung A20', 'Tampa traseira', '2025-09-06', '02:06:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 1282.01, 192.05, 0.00, 0.00, 0.00, NULL, 1),
(10331, 1, 1, NULL, NULL, 'Rafael Costa', '80929282933', '20443247583', NULL, 'Realme 7', 'Substituição gaveta SIM', '2025-07-24', '20:55:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 1116.56, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10332, 1, 1, NULL, NULL, 'Daniela Pires', '92942559249', '33741405423', NULL, 'iPhone 11', 'Microfone', '2025-08-09', '01:56:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 617.09, 0.00, 0.00, 0.00, NULL, 1),
(10333, 1, 1, NULL, NULL, 'Sabrina Correia', '86972214605', '20813154185', NULL, 'Moto G20', 'Recuperação de software', '2025-07-21', '07:54:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 109.21, 321.79, 320.86, 0.00, 0.00, 0.00, NULL, 1),
(10334, 1, 1, NULL, NULL, 'Nicole Siqueira', '18937017862', '05298504875', NULL, 'iPhone 11', 'Conector de carga', '2025-09-08', '23:54:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 753.76, 0.00, 282.00, 0.00, 0.00, NULL, 1),
(10335, 1, 1, NULL, NULL, 'Yasmin Duarte', '61955578062', '06005962362', NULL, 'iPhone XR', 'Câmera frontal', '2025-07-04', '01:10:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 1454.50, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10336, 1, 1, NULL, NULL, 'Uelinton Moraes', '98954346747', '30571055241', NULL, 'Moto G50', 'Substituição gaveta SIM', '2025-07-25', '08:47:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 1350.54, 0.00, 0.00, 0.00, NULL, 1),
(10337, 1, 1, NULL, NULL, 'Matheus Araújo', '57953181250', '67246820344', NULL, 'Poco X3', 'Conector de carga', '2025-09-13', '18:45:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 600.93, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10338, 1, 1, NULL, NULL, 'Nathalia Campos', '12901148407', '14562113506', NULL, 'Samsung A20', 'Substituição flex power', '2025-07-20', '16:54:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 2.39, 414.81, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10339, 1, 1, NULL, NULL, 'Carla Freitas', '83964114902', '71485515700', NULL, 'Moto G50', 'Troca de bateria', '2025-10-27', '11:53:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 819.00, 0.00, 0.00, NULL, 1),
(10340, 1, 1, NULL, NULL, 'Juliana Prado', '77967200021', '45071799327', NULL, 'Realme 7', 'Câmera traseira', '2025-08-18', '08:26:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 369.00, 18.00, 0.00, 0.00, NULL, 1),
(10341, 1, 1, NULL, NULL, 'Pedro Almeida', '26927938645', '76403470847', NULL, 'Moto G10', 'Limpeza interna', '2025-07-31', '08:16:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 1150.48, 0.00, 58.20, 0.00, 0.00, 0.00, NULL, 1),
(10342, 1, 1, NULL, NULL, 'Valéria Dias', '55992611658', '58884265371', NULL, 'iPhone 11', 'Recuperação de software', '2025-08-06', '04:13:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 60.54, 0.00, 225.00, 0.00, 0.00, NULL, 1),
(10343, 1, 1, NULL, NULL, 'Paulo César', '35958180272', '31091057936', NULL, 'Moto G50', 'Substituição flex sub', '2025-08-23', '11:53:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 445.56, 0.00, 161.00, 0.00, 0.00, NULL, 1),
(10344, 1, 1, NULL, NULL, 'Zé Roberto', '82996527510', '59868196212', NULL, 'Moto G50', 'Limpeza interna', '2025-09-14', '12:09:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 913.00, 0.00, 0.00, NULL, 1),
(10345, 1, 1, NULL, NULL, 'Letícia Carvalho', '59980654890', '38525366051', NULL, 'iPhone 11', 'Alto-falante', '2025-08-22', '01:39:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 911.52, 84.45, 0.00, 0.00, 0.00, NULL, 1),
(10346, 1, 1, NULL, NULL, 'Hugo Rezende', '39928630081', '06627844869', NULL, 'Asus Zenfone 6', 'Substituição flex power', '2025-09-18', '02:39:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 562.59, 0.00, 473.32, 0.00, 0.00, 0.00, NULL, 1),
(10347, 1, 1, NULL, NULL, 'Renan Tavares', '59973587076', '13682863050', NULL, 'Asus Zenfone 6', 'Conector de carga', '2025-07-12', '16:23:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 320.46, 0.00, 0.00, 0.00, NULL, 1),
(10348, 1, 1, NULL, NULL, 'Henrique Duarte', '57973624952', '92259814747', NULL, 'Samsung S10', 'Reparo Wi-Fi', '2025-09-07', '15:38:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 1449.13, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10349, 1, 1, NULL, NULL, 'Fabio Fernandes', '91970102227', '41415794279', NULL, 'Realme 7', 'Higienização geral', '2025-09-04', '04:42:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 57.75, 0.00, 0.00, 75.00, 0.00, 0.00, NULL, 1),
(10350, 1, 1, NULL, NULL, 'Rodrigo Barros', '79951525573', '41721476951', NULL, 'Redmi Note 8', 'Câmera traseira', '2025-10-03', '09:39:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 102.92, 69.00, 0.00, 0.00, NULL, 1),
(10351, 1, 1, NULL, NULL, 'Gabriela Ramos', '79930885639', '59705509866', NULL, 'Moto G20', 'Substituição flex power', '2025-07-29', '06:32:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 252.08, 39.53, 80.07, 0.00, 0.00, 0.00, NULL, 1),
(10352, 1, 1, NULL, NULL, 'Otávio Prado', '74946105471', '10718035360', NULL, 'iPhone 13', 'Alto-falante', '2025-10-13', '19:14:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 75.87, 0.00, 138.23, 3.00, 0.00, 0.00, NULL, 1),
(10353, 1, 1, NULL, NULL, 'Nicole Siqueira', '79984946324', '12631686975', NULL, 'Moto G50', 'Substituição flex sub', '2025-07-17', '21:07:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 74.31, 243.92, 75.24, 0.00, 0.00, 0.00, NULL, 1),
(10354, 1, 1, NULL, NULL, 'Queila Moraes', '15949572472', '46381400546', NULL, 'Asus Zenfone 6', 'Higienização geral', '2025-07-10', '10:05:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 1427.64, 0.00, 0.00, 0.00, NULL, 1),
(10355, 1, 1, NULL, NULL, 'Rodrigo Barros', '33909880948', '65487027454', NULL, 'Samsung A32', 'Atualização de sistema', '2025-10-20', '00:41:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 299.00, 0.00, 0.00, NULL, 1),
(10356, 1, 1, NULL, NULL, 'Felipe Teixeira', '54914597126', '64333171485', NULL, 'Moto G50', 'Troca de carcaça', '2025-09-16', '21:58:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 174.30, 759.45, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10357, 1, 1, NULL, NULL, 'Gustavo Nunes', '55940879763', '93345202762', NULL, 'Realme 7', 'Atualização de sistema', '2025-08-22', '14:42:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 532.33, 0.00, 467.00, 0.00, 0.00, NULL, 1),
(10358, 1, 1, NULL, NULL, 'Isabela Monteiro', '61987557943', '68272945263', NULL, 'Moto G10', 'Aplicação de película', '2025-09-02', '01:33:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 153.78, 0.00, 137.14, 331.00, 0.00, 0.00, NULL, 1),
(10359, 1, 1, NULL, NULL, 'Ana Paula Silva', '98994265114', '78719797010', NULL, 'Samsung A20', 'Troca de carcaça', '2025-09-28', '04:00:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 44.92, 214.85, 506.00, 0.00, 0.00, NULL, 1),
(10360, 1, 1, NULL, NULL, 'Nathalia Campos', '17956520636', '55415169259', NULL, 'Moto G20', 'Conector de carga', '2025-07-31', '05:54:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 107.44, 492.18, 0.00, 259.00, 0.00, 0.00, NULL, 1),
(10361, 1, 1, NULL, NULL, 'Mariana Oliveira', '79914444967', '03595897764', NULL, 'iPhone XR', 'Substituição flex sub', '2025-07-13', '08:34:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 1498.18, 0.00, 0.00, 0.00, NULL, 1),
(10362, 1, 1, NULL, NULL, 'Gabriela Ramos', '64933464791', '73297600582', NULL, 'Redmi Note 8', 'Troca de bateria', '2025-09-29', '21:59:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 480.83, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10363, 1, 1, NULL, NULL, 'Valéria Dias', '35931057731', '61784038736', NULL, 'Moto G50', 'Substituição gaveta SIM', '2025-08-23', '19:29:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 265.58, 0.00, 13.88, 906.00, 0.00, 0.00, NULL, 1),
(10364, 1, 1, NULL, NULL, 'Valéria Dias', '41980538391', '64656359659', NULL, 'Samsung A32', 'Aplicação de película', '2025-09-24', '23:24:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 724.73, 0.00, 101.64, 85.00, 0.00, 0.00, NULL, 1),
(10365, 1, 1, NULL, NULL, 'Nathalia Campos', '38973711585', '73177269408', NULL, 'Asus Zenfone 6', 'Troca de bateria', '2025-08-31', '08:46:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 1256.00, 0.00, 0.00, NULL, 1),
(10366, 1, 1, NULL, NULL, 'Otávio Prado', '40927314943', '94133342858', NULL, 'iPhone 12', 'Substituição flex sub', '2025-10-05', '10:45:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 507.00, 0.00, 0.00, NULL, 1),
(10367, 1, 1, NULL, NULL, 'Bruna Santos', '37912303755', '75015471100', NULL, 'Realme 7', 'Troca de carcaça', '2025-07-14', '17:21:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 376.01, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10368, 1, 1, NULL, NULL, 'Hugo Rezende', '38924678159', '97839073329', NULL, 'Redmi Note 10', 'Substituição flex power', '2025-09-06', '05:36:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 58.20, 585.43, 226.00, 0.00, 0.00, NULL, 1),
(10369, 1, 1, NULL, NULL, 'Henrique Duarte', '62988564326', '68565480139', NULL, 'Moto G20', 'Substituição flex sub', '2025-08-18', '00:26:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 15.86, 151.43, 61.00, 0.00, 0.00, NULL, 1),
(10370, 1, 1, NULL, NULL, 'Rafael Costa', '18972247113', '52330927543', NULL, 'Redmi Note 8', 'Substituição flex sub', '2025-07-04', '17:21:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 445.15, 0.00, 224.30, 0.00, 0.00, 0.00, NULL, 1),
(10371, 1, 1, NULL, NULL, 'Felipe Teixeira', '13931545816', '77468335116', NULL, 'Redmi Note 10', 'Recuperação de software', '2025-09-10', '09:42:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 113.05, 0.00, 188.23, 0.00, 0.00, 0.00, NULL, 1),
(10372, 1, 1, NULL, NULL, 'Camila Rocha', '67932506385', '86082494520', NULL, 'Moto G50', 'Reparo Wi-Fi', '2025-10-13', '01:19:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 588.00, 0.00, 0.00, NULL, 1),
(10373, 1, 1, NULL, NULL, 'Luana Ribeiro', '90971204897', '93483060652', NULL, 'iPhone 12', 'Reparo Wi-Fi', '2025-09-23', '10:15:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 80.21, 107.01, 442.00, 0.00, 0.00, NULL, 1),
(10374, 1, 1, NULL, NULL, 'João Lucas', '98900872727', '10992904666', NULL, 'Moto G50', 'Reparo Wi-Fi', '2025-10-01', '10:05:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 219.84, 33.52, 8.72, 0.00, 0.00, 0.00, NULL, 1),
(10375, 1, 1, NULL, NULL, 'Otávio Prado', '31917629735', '54143461168', NULL, 'Asus Zenfone 6', 'Atualização de sistema', '2025-08-07', '04:15:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 898.47, 0.00, 573.00, 0.00, 0.00, NULL, 1),
(10376, 1, 1, NULL, NULL, 'Tatiane Nogueira', '90990735247', '32211626990', NULL, 'Moto G50', 'Recuperação de software', '2025-09-04', '10:04:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 292.37, 52.90, 0.00, 29.00, 0.00, 0.00, NULL, 1),
(10377, 1, 1, NULL, NULL, 'João Lucas', '27902439343', '53893660074', NULL, 'Samsung S21', 'Câmera traseira', '2025-09-12', '16:51:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 1182.90, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10378, 1, 1, NULL, NULL, 'Mariana Oliveira', '39918458735', '09331717595', NULL, 'Poco X3', 'Microfone', '2025-10-28', '18:02:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 503.31, 334.22, 291.00, 0.00, 0.00, NULL, 1),
(10379, 1, 1, NULL, NULL, 'Ingrid Falcão', '72955689005', '33031277765', NULL, 'Moto G20', 'Aplicação de película', '2025-10-13', '10:17:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 264.29, 0.00, 43.00, 0.00, 0.00, NULL, 1),
(10380, 1, 1, NULL, NULL, 'Fabio Fernandes', '66969860729', '28183727423', NULL, 'Samsung A20', 'Substituição flex sub', '2025-09-11', '19:16:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 710.64, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10381, 1, 1, NULL, NULL, 'Isabela Monteiro', '72927028110', '62053418120', NULL, 'Redmi Note 10', 'Troca de carcaça', '2025-09-13', '20:36:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 4.11, 0.00, 2.20, 139.00, 0.00, 0.00, NULL, 1),
(10382, 1, 1, NULL, NULL, 'Matheus Araújo', '21967520674', '73658006913', NULL, 'Moto G10', 'Troca de carcaça', '2025-10-03', '10:06:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 827.87, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10383, 1, 1, NULL, NULL, 'Nicole Siqueira', '12954906505', '32179622326', NULL, 'iPhone 12', 'Troca de bateria', '2025-08-21', '17:33:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 173.91, 44.35, 0.00, 0.00, 0.00, NULL, 1),
(10384, 1, 1, NULL, NULL, 'Uelinton Moraes', '34969831222', '36779157404', NULL, 'iPhone 13', 'Conector de carga', '2025-08-28', '12:31:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 122.83, 63.64, 54.92, 0.00, 0.00, 0.00, NULL, 1),
(10385, 1, 1, NULL, NULL, 'Maurício Torres', '90921801102', '83695548963', NULL, 'iPhone 11', 'Aplicação de película', '2025-10-25', '19:53:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 887.84, 101.04, 0.00, 0.00, 0.00, NULL, 1),
(10386, 1, 1, NULL, NULL, 'Wellington Silva', '63952477262', '52969842197', NULL, 'Redmi Note 8', 'Conector de carga', '2025-08-22', '03:23:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 510.14, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10387, 1, 1, NULL, NULL, 'Otávio Prado', '43995776394', '19593274156', NULL, 'Poco X3', 'Troca de bateria', '2025-08-06', '12:42:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 475.32, 0.00, 0.00, 68.00, 0.00, 0.00, NULL, 1),
(10388, 1, 1, NULL, NULL, 'Mariana Oliveira', '81907683267', '19987445893', NULL, 'iPhone XR', 'Troca de bateria', '2025-07-08', '06:40:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 487.00, 0.00, 0.00, NULL, 1),
(10389, 1, 1, NULL, NULL, 'Larissa Rezende', '62989050743', '14942075993', NULL, 'Redmi Note 8', 'Substituição gaveta SIM', '2025-07-09', '05:53:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 268.30, 281.12, 181.46, 0.00, 0.00, 0.00, NULL, 1),
(10390, 1, 1, NULL, NULL, 'Pamela Ferreira', '65975339175', '28896801459', NULL, 'Poco X3', 'Tampa traseira', '2025-08-15', '18:19:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 211.71, 134.35, 1134.00, 0.00, 0.00, NULL, 1),
(10391, 1, 1, NULL, NULL, 'Uelinton Moraes', '78900958241', '64545342691', NULL, 'Samsung A20', 'Câmera traseira', '2025-08-11', '11:59:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 1036.43, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10392, 1, 1, NULL, NULL, 'Paulo César', '41981694083', '48839333899', NULL, 'Samsung S10', 'Troca de bateria', '2025-07-14', '21:59:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.84, 4.43, 0.00, 59.00, 0.00, 0.00, NULL, 1),
(10393, 1, 1, NULL, NULL, 'Anderson Brito', '20900884636', '17780697830', NULL, 'Samsung A32', 'Troca de tela', '2025-09-17', '01:39:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 961.35, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10394, 1, 1, NULL, NULL, 'Otávio Prado', '17981727470', '37947173031', NULL, 'iPhone 13', 'Troca de tela', '2025-09-24', '11:20:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 119.61, 385.76, 0.00, 90.00, 0.00, 0.00, NULL, 1),
(10395, 1, 1, NULL, NULL, 'Uelinton Moraes', '37965979420', '91774732448', NULL, 'iPhone 11', 'Alto-falante', '2025-09-12', '02:26:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 325.37, 0.00, 991.00, 0.00, 0.00, NULL, 1),
(10396, 1, 1, NULL, NULL, 'Letícia Carvalho', '88912963822', '36909195427', NULL, 'iPhone 11', 'Recuperação de software', '2025-08-02', '12:31:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 1125.20, 0.00, 318.00, 0.00, 0.00, NULL, 1),
(10397, 1, 1, NULL, NULL, 'Felipe Teixeira', '41983632806', '02949532390', NULL, 'Moto G50', 'Conector de carga', '2025-07-26', '11:31:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 221.80, 45.27, 72.00, 0.00, 0.00, NULL, 1),
(10398, 1, 1, NULL, NULL, 'Larissa Rezende', '93924139046', '53857118940', NULL, 'Moto G10', 'Higienização geral', '2025-08-24', '04:01:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 628.69, 387.21, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10399, 1, 1, NULL, NULL, 'Mariana Oliveira', '55980889755', '76084702759', NULL, 'Poco X3', 'Higienização geral', '2025-08-15', '19:31:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 831.97, 340.15, 129.00, 0.00, 0.00, NULL, 1),
(10400, 1, 1, NULL, NULL, 'Tatiane Nogueira', '31989753159', '58920197655', NULL, 'Asus Zenfone 6', 'Troca de bateria', '2025-09-20', '08:17:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 109.63, 226.76, 76.73, 0.00, 0.00, 0.00, NULL, 1),
(10401, 1, 1, NULL, NULL, 'Renan Tavares', '12968362742', '79005292375', NULL, 'Samsung S21', 'Alto-falante', '2025-08-26', '00:17:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 690.59, 123.00, 0.00, 0.00, NULL, 1),
(10402, 1, 1, NULL, NULL, 'Pamela Ferreira', '22954642459', '78547390195', NULL, 'iPhone 11', 'Conector de carga', '2025-08-01', '20:04:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 148.21, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10403, 1, 1, NULL, NULL, 'Paulo César', '40935429870', '45160433921', NULL, 'Moto G20', 'Limpeza interna', '2025-10-12', '20:37:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 0.62, 255.13, 17.00, 0.00, 0.00, NULL, 1),
(10404, 1, 1, NULL, NULL, 'Felipe Teixeira', '21943668388', '35307854779', NULL, 'Moto G50', 'Aplicação de película', '2025-10-25', '17:11:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 473.14, 72.41, 164.99, 0.00, 0.00, 0.00, NULL, 1),
(10405, 1, 1, NULL, NULL, 'Tatiane Nogueira', '12951549120', '61069679667', NULL, 'Samsung A32', 'Alto-falante', '2025-08-29', '05:08:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 22.62, 234.52, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10406, 1, 1, NULL, NULL, 'Letícia Carvalho', '37985963161', '76219665906', NULL, 'Samsung S10', 'Câmera traseira', '2025-07-27', '00:39:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 73.76, 0.00, 0.00, 30.00, 0.00, 0.00, NULL, 1),
(10407, 1, 1, NULL, NULL, 'Nicole Siqueira', '49950276668', '27113585495', NULL, 'Moto G20', 'Conector de carga', '2025-09-09', '11:29:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 294.45, 395.75, 804.36, 0.00, 0.00, 0.00, NULL, 1),
(10408, 1, 1, NULL, NULL, 'Letícia Carvalho', '11927986954', '32904004317', NULL, 'Samsung A20', 'Limpeza interna', '2025-09-10', '07:14:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 539.70, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10409, 1, 1, NULL, NULL, 'Carla Freitas', '92955812330', '64415497265', NULL, 'Poco X3', 'Alto-falante', '2025-09-19', '18:25:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 0.00, 252.38, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10410, 1, 1, NULL, NULL, 'Gustavo Nunes', '88952472840', '30663309767', NULL, 'Redmi Note 8', 'Câmera traseira', '2025-09-06', '06:21:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 25.58, 218.48, 0.00, 280.00, 0.00, 0.00, NULL, 1),
(10411, 1, 1, NULL, NULL, 'Bruna Santos', '23999318812', '68374332081', NULL, 'iPhone 11', 'Troca de carcaça', '2025-08-01', '14:09:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 558.17, 0.00, 526.40, 0.00, 0.00, 0.00, NULL, 1),
(10412, 1, 1, NULL, NULL, 'Pamela Ferreira', '87980191017', '49830556146', NULL, 'Samsung A20', 'Câmera traseira', '2025-07-14', '16:50:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 1281.48, 0.00, 0.00, 4.00, 0.00, 0.00, NULL, 1),
(10413, 1, 1, NULL, NULL, 'Luana Ribeiro', '12915049727', '30352303507', NULL, 'Moto G10', 'Tampa traseira', '2025-09-22', '07:14:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 3.50, 322.57, 0.00, 784.00, 0.00, 0.00, NULL, 1),
(10414, 1, 1, NULL, NULL, 'Aline Souza', '62912499320', '09873681021', NULL, 'iPhone 12', 'Tampa traseira', '2025-08-31', '18:52:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:03', '2025-11-07 13:31:39', 0.00, 868.19, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10415, 1, 1, NULL, NULL, 'Zé Roberto', '75929922311', '32197796837', NULL, 'Samsung A20', 'Higienização geral', '2025-09-08', '00:58:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 874.57, 131.44, 26.00, 0.00, 0.00, NULL, 1),
(10416, 1, 1, NULL, NULL, 'Bruna Santos', '36996825179', '37461713849', NULL, 'Samsung A32', 'Tampa traseira', '2025-10-21', '06:38:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 88.55, 134.16, 0.00, 0.00, 0.00, NULL, 1),
(10417, 1, 1, NULL, NULL, 'Kleber Santana', '48990251042', '95389100433', NULL, 'Samsung S10', 'Higienização geral', '2025-09-01', '18:54:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 472.57, 0.00, 887.00, 0.00, 0.00, NULL, 1),
(10418, 1, 1, NULL, NULL, 'Mariana Oliveira', '39931141217', '41760118218', NULL, 'Samsung A20', 'Aplicação de película', '2025-08-11', '00:23:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 341.62, 246.11, 19.62, 0.00, 0.00, 0.00, NULL, 1),
(10419, 1, 1, NULL, NULL, 'Uelinton Moraes', '80910550947', '78119742405', NULL, 'Samsung A20', 'Lente da câmera', '2025-09-19', '07:46:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 837.53, 0.00, 97.23, 0.00, 0.00, 0.00, NULL, 1),
(10420, 1, 1, NULL, NULL, 'Ana Paula Silva', '96987202667', '46532596489', NULL, 'Nokia 5.3', 'Câmera frontal', '2025-07-09', '21:52:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 877.74, 0.00, 438.29, 0.00, 0.00, 0.00, NULL, 1),
(10421, 1, 1, NULL, NULL, 'Thiago Martins', '33916424598', '77348466417', NULL, 'Moto G50', 'Substituição flex sub', '2025-09-02', '06:10:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 213.36, 0.00, 0.00, 486.00, 0.00, 0.00, NULL, 1),
(10422, 1, 1, NULL, NULL, 'Matheus Araújo', '27982040503', '95195489009', NULL, 'Moto G10', 'Recuperação de software', '2025-10-15', '03:01:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 123.33, 467.69, 27.39, 0.00, 0.00, 0.00, NULL, 1),
(10423, 1, 1, NULL, NULL, 'Elaine Alves', '53970848488', '93077749731', NULL, 'Samsung S21', 'Substituição flex sub', '2025-08-06', '06:26:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 237.00, 0.00, 0.00, NULL, 1),
(10424, 1, 1, NULL, NULL, 'Carla Freitas', '82949982596', '92271526221', NULL, 'Redmi Note 8', 'Tampa traseira', '2025-10-29', '17:44:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 733.33, 0.00, 0.00, 434.00, 0.00, 0.00, NULL, 1),
(10425, 1, 1, NULL, NULL, 'Aline Souza', '85942538885', '48841882603', NULL, 'Samsung A20', 'Aplicação de película', '2025-07-03', '13:12:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 31.70, 0.00, 1149.39, 4.00, 0.00, 0.00, NULL, 1),
(10426, 1, 1, NULL, NULL, 'Thiago Martins', '53982093286', '37816545919', NULL, 'Realme 7', 'Troca de bateria', '2025-07-24', '17:13:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 548.40, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10427, 1, 1, NULL, NULL, 'Vinícius Moreira', '53940394982', '39486260819', NULL, 'Redmi Note 8', 'Substituição gaveta SIM', '2025-10-28', '11:32:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 155.59, 40.62, 66.00, 0.00, 0.00, NULL, 1),
(10428, 1, 1, NULL, NULL, 'Aline Souza', '97985205084', '27336396269', NULL, 'Samsung S10', 'Conector de carga', '2025-07-30', '01:07:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 203.48, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10429, 1, 1, NULL, NULL, 'Zé Roberto', '72980547357', '73306197297', NULL, 'Samsung S21', 'Tampa traseira', '2025-09-15', '05:12:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 665.86, 809.28, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10430, 1, 1, NULL, NULL, 'Luana Ribeiro', '25984239063', '62771952307', NULL, 'Samsung A32', 'Substituição gaveta SIM', '2025-10-20', '04:48:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 10.01, 138.67, 292.00, 0.00, 0.00, NULL, 1),
(10431, 1, 1, NULL, NULL, 'Queila Moraes', '53932361168', '26172296831', NULL, 'Poco X3', 'Higienização geral', '2025-07-23', '04:30:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 222.00, 0.00, 47.00, 0.00, 0.00, NULL, 1),
(10432, 1, 1, NULL, NULL, 'Daniela Pires', '78941554307', '17019977724', NULL, 'Samsung S21', 'Atualização de sistema', '2025-10-30', '02:36:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 443.40, 63.06, 0.00, 0.00, 0.00, NULL, 1),
(10433, 1, 1, NULL, NULL, 'Elaine Alves', '32922977702', '36099683197', NULL, 'Nokia 5.3', 'Troca de tela', '2025-07-05', '03:46:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 14.12, 0.00, 1388.66, 0.00, 0.00, 0.00, NULL, 1),
(10434, 1, 1, NULL, NULL, 'Sabrina Correia', '47996853831', '45785399108', NULL, 'Samsung S21', 'Lente da câmera', '2025-09-18', '04:31:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 118.76, 131.59, 142.00, 0.00, 0.00, NULL, 1),
(10435, 1, 1, NULL, NULL, 'Otávio Prado', '64996392143', '15507265975', NULL, 'Moto G10', 'Câmera frontal', '2025-07-30', '09:31:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 3.15, 104.98, 0.00, 90.00, 0.00, 0.00, NULL, 1),
(10436, 1, 1, NULL, NULL, 'Gabriela Ramos', '80908957724', '92539082423', NULL, 'iPhone 13', 'Substituição gaveta SIM', '2025-10-22', '14:00:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 196.27, 0.00, 450.00, 0.00, 0.00, NULL, 1),
(10437, 1, 1, NULL, NULL, 'Uelinton Moraes', '31962438475', '43379947083', NULL, 'iPhone 12', 'Atualização de sistema', '2025-10-06', '03:20:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 157.26, 314.00, 0.00, 0.00, NULL, 1),
(10438, 1, 1, NULL, NULL, 'Renan Tavares', '97915387987', '34401384497', NULL, 'Samsung A32', 'Troca de carcaça', '2025-08-19', '21:33:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 140.00, 0.00, 0.00, NULL, 1),
(10439, 1, 1, NULL, NULL, 'Pedro Almeida', '44931975280', '59376197368', NULL, 'iPhone XR', 'Troca de tela', '2025-08-02', '21:36:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 342.40, 336.25, 0.00, 251.00, 0.00, 0.00, NULL, 1),
(10440, 1, 1, NULL, NULL, 'Hugo Rezende', '96922560909', '32771825314', NULL, 'Moto G10', 'Aplicação de película', '2025-10-17', '00:49:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 194.09, 76.63, 0.00, 0.00, 0.00, NULL, 1),
(10441, 1, 1, NULL, NULL, 'Anderson Brito', '15913101886', '47800473621', NULL, 'Nokia 5.3', 'Câmera frontal', '2025-08-01', '06:42:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 1421.11, 0.00, 0.00, 0.00, NULL, 1),
(10442, 1, 1, NULL, NULL, 'Anderson Brito', '25903267602', '08534234568', NULL, 'Moto G20', 'Alto-falante', '2025-07-17', '13:46:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 888.03, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10443, 1, 1, NULL, NULL, 'Thiago Martins', '17910625304', '53462816828', NULL, 'Samsung A20', 'Alto-falante', '2025-07-02', '00:24:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 146.59, 10.69, 0.00, 476.00, 0.00, 0.00, NULL, 1),
(10444, 1, 1, NULL, NULL, 'Valéria Dias', '48976263306', '03911763180', NULL, 'Samsung A20', 'Substituição flex power', '2025-10-06', '19:36:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 1359.00, 0.00, 0.00, NULL, 1),
(10445, 1, 1, NULL, NULL, 'Patrícia Lima', '46901255965', '55609185546', NULL, 'iPhone XR', 'Substituição flex sub', '2025-07-19', '13:07:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 1137.00, 0.00, 0.00, NULL, 1),
(10446, 1, 1, NULL, NULL, 'Thiago Martins', '42998260388', '65924445989', NULL, 'Realme 7', 'Troca de bateria', '2025-07-26', '06:13:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 219.55, 0.00, 120.00, 0.00, 0.00, NULL, 1),
(10447, 1, 1, NULL, NULL, 'Thiago Martins', '81919449275', '55528030735', NULL, 'Nokia 5.3', 'Limpeza interna', '2025-09-14', '14:09:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 1064.00, 0.00, 0.00, NULL, 1),
(10448, 1, 1, NULL, NULL, 'Maurício Torres', '54988955140', '57741247213', NULL, 'Poco X3', 'Higienização geral', '2025-08-26', '03:25:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 799.83, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10449, 1, 1, NULL, NULL, 'Yasmin Duarte', '35968904579', '82042019175', NULL, 'Poco X3', 'Reparo Wi-Fi', '2025-09-13', '11:32:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 552.37, 24.45, 0.37, 0.00, 0.00, 0.00, NULL, 1),
(10450, 1, 1, NULL, NULL, 'Daniela Pires', '51926284913', '60108140198', NULL, 'iPhone 12', 'Aplicação de película', '2025-07-13', '17:43:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 718.69, 0.00, 556.00, 0.00, 0.00, NULL, 1),
(10451, 1, 1, NULL, NULL, 'Henrique Duarte', '13984605636', '23081864184', NULL, 'Asus Zenfone 6', 'Lente da câmera', '2025-07-24', '16:47:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 354.71, 621.71, 0.00, 0.00, 0.00, NULL, 1),
(10452, 1, 1, NULL, NULL, 'Valéria Dias', '99947775905', '44850537118', NULL, 'Realme 7', 'Reparo Wi-Fi', '2025-07-02', '05:43:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 380.09, 176.31, 512.00, 0.00, 0.00, NULL, 1),
(10453, 1, 1, NULL, NULL, 'Renan Tavares', '59981105238', '15612416198', NULL, 'iPhone 13', 'Câmera frontal', '2025-08-01', '17:48:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 1497.00, 0.00, 0.00, NULL, 1),
(10454, 1, 1, NULL, NULL, 'Zé Roberto', '88990671389', '25064685438', NULL, 'iPhone XR', 'Câmera traseira', '2025-09-19', '17:16:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 486.53, 114.00, 0.00, 0.00, NULL, 1),
(10455, 1, 1, NULL, NULL, 'Larissa Rezende', '22911804881', '12644111947', NULL, 'iPhone XR', 'Troca de tela', '2025-07-26', '08:28:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 8.43, 414.66, 0.00, 498.00, 0.00, 0.00, NULL, 1),
(10456, 1, 1, NULL, NULL, 'Mariana Oliveira', '66981289315', '75806028863', NULL, 'Moto G10', 'Câmera frontal', '2025-08-17', '18:14:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 522.58, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10457, 1, 1, NULL, NULL, 'Gustavo Nunes', '19909654269', '33116946987', NULL, 'iPhone 13', 'Limpeza interna', '2025-10-09', '22:09:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 87.55, 142.34, 0.00, 0.00, 0.00, NULL, 1),
(10458, 1, 1, NULL, NULL, 'Gabriela Ramos', '81921771329', '35479916409', NULL, 'Samsung A20', 'Reparo Wi-Fi', '2025-10-25', '21:11:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 313.23, 51.66, 729.48, 0.00, 0.00, 0.00, NULL, 1),
(10459, 1, 1, NULL, NULL, 'Renan Tavares', '60909757686', '68790476630', NULL, 'Redmi Note 10', 'Microfone', '2025-09-11', '13:20:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 130.10, 0.00, 1159.61, 0.00, 0.00, 0.00, NULL, 1),
(10460, 1, 1, NULL, NULL, 'Zé Roberto', '76903549608', '60477669303', NULL, 'Moto G50', 'Troca de tela', '2025-09-25', '07:07:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 134.20, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10461, 1, 1, NULL, NULL, 'Henrique Duarte', '25900403388', '02680560256', NULL, 'Moto G10', 'Alto-falante', '2025-10-01', '12:29:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 633.00, 0.00, 0.00, NULL, 1),
(10462, 1, 1, NULL, NULL, 'Patrícia Lima', '19975750528', '78049582622', NULL, 'iPhone 12', 'Substituição flex power', '2025-09-09', '13:05:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 127.55, 111.44, 0.00, 288.00, 0.00, 0.00, NULL, 1),
(10463, 1, 1, NULL, NULL, 'Nicole Siqueira', '15922244796', '35232903898', NULL, 'Moto G20', 'Higienização geral', '2025-10-01', '17:09:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 804.24, 0.00, 467.00, 0.00, 0.00, NULL, 1),
(10464, 1, 1, NULL, NULL, 'Rodrigo Barros', '89997255917', '78440312977', NULL, 'Samsung A20', 'Substituição flex power', '2025-08-30', '00:45:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 1178.26, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10465, 1, 1, NULL, NULL, 'Otávio Prado', '15985864623', '15628338468', NULL, 'Redmi Note 10', 'Reparo Wi-Fi', '2025-07-02', '19:49:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 372.75, 136.97, 447.00, 0.00, 0.00, NULL, 1),
(10466, 1, 1, NULL, NULL, 'Renan Tavares', '91925216727', '21121949469', NULL, 'Samsung S21', 'Câmera frontal', '2025-08-16', '19:51:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 465.67, 75.18, 0.00, 0.00, 0.00, NULL, 1),
(10467, 1, 1, NULL, NULL, 'Henrique Duarte', '92936411773', '73251990916', NULL, 'Redmi Note 8', 'Microfone', '2025-08-18', '03:20:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 124.64, 576.07, 0.00, 0.00, 0.00, NULL, 1),
(10468, 1, 1, NULL, NULL, 'Tatiane Nogueira', '27910448665', '60689928414', NULL, 'Samsung A20', 'Lente da câmera', '2025-09-10', '10:58:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 1229.18, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10469, 1, 1, NULL, NULL, 'Carla Freitas', '75983093583', '04132809452', NULL, 'Moto G50', 'Tampa traseira', '2025-07-06', '09:53:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 305.86, 106.43, 350.59, 0.00, 0.00, 0.00, NULL, 1),
(10470, 1, 1, NULL, NULL, 'Felipe Teixeira', '14950929590', '73306115836', NULL, 'iPhone XR', 'Limpeza interna', '2025-10-20', '06:07:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 405.26, 0.00, 36.81, 176.00, 0.00, 0.00, NULL, 1),
(10471, 1, 1, NULL, NULL, 'Carla Freitas', '80991381139', '11033644622', NULL, 'Poco X3', 'Substituição flex power', '2025-07-07', '19:59:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 20.69, 203.56, 38.59, 0.00, 0.00, 0.00, NULL, 1),
(10472, 1, 1, NULL, NULL, 'Rafael Costa', '88917272851', '95522882834', NULL, 'Redmi Note 8', 'Substituição flex sub', '2025-08-02', '13:53:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 1299.20, 169.71, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10473, 1, 1, NULL, NULL, 'Carla Freitas', '32927042327', '08593761971', NULL, 'Redmi Note 10', 'Limpeza interna', '2025-08-03', '18:25:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 364.62, 233.82, 0.00, 0.00, 0.00, NULL, 1),
(10474, 1, 1, NULL, NULL, 'Vinícius Moreira', '27944415264', '83094756810', NULL, 'Samsung S21', 'Troca de bateria', '2025-07-03', '11:31:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 468.24, 333.00, 0.00, 0.00, NULL, 1),
(10475, 1, 1, NULL, NULL, 'Juliana Prado', '69953580118', '24733479651', NULL, 'Moto G10', 'Troca de carcaça', '2025-09-09', '03:35:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 1347.39, 144.03, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10476, 1, 1, NULL, NULL, 'Juliana Prado', '24917338584', '81949601877', NULL, 'Redmi Note 10', 'Higienização geral', '2025-07-22', '14:05:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 441.01, 0.00, 201.29, 198.00, 0.00, 0.00, NULL, 1),
(10477, 1, 1, NULL, NULL, 'Camila Rocha', '35906785975', '49907038036', NULL, 'Samsung A20', 'Troca de tela', '2025-07-04', '02:29:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 745.25, 7.41, 13.90, 0.00, 0.00, 0.00, NULL, 1),
(10478, 1, 1, NULL, NULL, 'Uelinton Moraes', '31958216673', '90760494023', NULL, 'iPhone 12', 'Higienização geral', '2025-07-24', '01:33:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 43.03, 79.46, 64.00, 0.00, 0.00, NULL, 1),
(10479, 1, 1, NULL, NULL, 'Fabio Fernandes', '65993855778', '04865505868', NULL, 'iPhone XR', 'Recuperação de software', '2025-09-04', '10:42:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 149.08, 73.06, 423.00, 0.00, 0.00, NULL, 1),
(10480, 1, 1, NULL, NULL, 'Rodrigo Barros', '23911869831', '25571388686', NULL, 'iPhone XR', 'Alto-falante', '2025-09-27', '08:16:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 818.59, 438.00, 0.00, 0.00, NULL, 1),
(10481, 1, 1, NULL, NULL, 'Larissa Rezende', '91985616114', '79427846426', NULL, 'iPhone 13', 'Troca de carcaça', '2025-09-09', '08:56:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 598.03, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10482, 1, 1, NULL, NULL, 'Kleber Santana', '49976095443', '46768014780', NULL, 'Samsung A20', 'Atualização de sistema', '2025-10-11', '18:55:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 29.24, 1056.69, 0.00, 62.00, 0.00, 0.00, NULL, 1),
(10483, 1, 1, NULL, NULL, 'Luana Ribeiro', '56923088007', '29313408768', NULL, 'Asus Zenfone 6', 'Atualização de sistema', '2025-10-10', '11:23:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 334.18, 0.00, 0.00, 494.00, 0.00, 0.00, NULL, 1),
(10484, 1, 1, NULL, NULL, 'Larissa Rezende', '96990245219', '41669661732', NULL, 'iPhone 13', 'Atualização de sistema', '2025-10-17', '04:35:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 361.00, 0.00, 0.00, NULL, 1),
(10485, 1, 1, NULL, NULL, 'Queila Moraes', '96930368371', '28449163432', NULL, 'Moto G20', 'Tampa traseira', '2025-08-03', '22:29:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 1284.80, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10486, 1, 1, NULL, NULL, 'Daniela Pires', '63979179962', '45490545113', NULL, 'Realme 7', 'Limpeza interna', '2025-10-04', '02:32:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 1407.09, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10487, 1, 1, NULL, NULL, 'Maurício Torres', '30957533990', '09031136157', NULL, 'iPhone 13', 'Lente da câmera', '2025-08-23', '18:57:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 854.28, 117.79, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10488, 1, 1, NULL, NULL, 'Gabriela Ramos', '18961078672', '23483297289', NULL, 'Redmi Note 10', 'Higienização geral', '2025-10-22', '21:11:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 540.40, 0.00, 313.96, 0.00, 0.00, 0.00, NULL, 1),
(10489, 1, 1, NULL, NULL, 'Valéria Dias', '46969114661', '31985650051', NULL, 'Samsung A20', 'Reparo Wi-Fi', '2025-10-24', '18:32:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 10.58, 1310.35, 151.00, 0.00, 0.00, NULL, 1);
INSERT INTO `ordens_servico` (`id`, `tenant_id`, `shop_id`, `responsavel_id`, `client_id`, `nome`, `telefone`, `cpf`, `endereco`, `modelo`, `servico`, `data_entrada`, `hora_entrada`, `data_conclusao`, `senha_padrao`, `senha_escrita`, `pagamento_tipo`, `status`, `observacao`, `pdf_path`, `criado_em`, `atualizado_em`, `valor_total`, `valor_pix`, `valor_dinheiro`, `valor_credito`, `valor_debito`, `valor_dinheiro_pix`, `valor_cartao`, `metodo_pagamento`, `pago`) VALUES
(10490, 1, 1, NULL, NULL, 'Juliana Prado', '42990270647', '70419239464', NULL, 'iPhone 12', 'Higienização geral', '2025-10-18', '11:47:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 56.48, 0.00, 260.47, 28.00, 0.00, 0.00, NULL, 1),
(10491, 1, 1, NULL, NULL, 'Aline Souza', '94952065927', '67805932779', NULL, 'Moto G20', 'Lente da câmera', '2025-10-14', '15:04:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 112.40, 14.90, 0.00, 16.00, 0.00, 0.00, NULL, 1),
(10492, 1, 1, NULL, NULL, 'Ingrid Falcão', '55987961422', '74051936899', NULL, 'iPhone 12', 'Troca de bateria', '2025-09-23', '09:46:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 78.10, 78.49, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10493, 1, 1, NULL, NULL, 'Anderson Brito', '27964942469', '16659499697', NULL, 'Samsung A20', 'Troca de bateria', '2025-08-25', '01:49:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 995.11, 0.00, 0.00, 0.00, NULL, 1),
(10494, 1, 1, NULL, NULL, 'Nathalia Campos', '85962363943', '74116874300', NULL, 'Moto G10', 'Tampa traseira', '2025-07-09', '16:10:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 1230.33, 0.00, 0.00, 0.00, NULL, 1),
(10495, 1, 1, NULL, NULL, 'Nicole Siqueira', '77900405403', '06917705383', NULL, 'Moto G20', 'Substituição flex sub', '2025-07-14', '21:22:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 33.78, 110.38, 0.00, 1107.00, 0.00, 0.00, NULL, 1),
(10496, 1, 1, NULL, NULL, 'Gabriela Ramos', '66991009185', '27979143690', NULL, 'Nokia 5.3', 'Troca de carcaça', '2025-09-15', '19:56:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 15.46, 0.00, 2.99, 1000.00, 0.00, 0.00, NULL, 1),
(10497, 1, 1, NULL, NULL, 'Vinícius Moreira', '25979166552', '26576108580', NULL, 'iPhone 13', 'Conector de carga', '2025-07-29', '13:07:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 267.88, 0.00, 546.63, 9.00, 0.00, 0.00, NULL, 1),
(10498, 1, 1, NULL, NULL, 'Anderson Brito', '75949823254', '12945267273', NULL, 'Samsung S10', 'Limpeza interna', '2025-08-10', '10:46:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 36.33, 24.58, 0.00, 0.00, 0.00, NULL, 1),
(10499, 1, 1, NULL, NULL, 'Aline Souza', '99979936298', '94535293349', NULL, 'Moto G20', 'Alto-falante', '2025-08-30', '17:12:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 891.66, 0.00, 0.00, 0.00, NULL, 1),
(10500, 1, 1, NULL, NULL, 'Yasmin Duarte', '54907470132', '90107469320', NULL, 'iPhone 12', 'Alto-falante', '2025-07-02', '22:21:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 700.88, 0.00, 346.03, 0.00, 0.00, 0.00, NULL, 1),
(10501, 1, 1, NULL, NULL, 'Pamela Ferreira', '55959695989', '21664502625', NULL, 'Poco X3', 'Conector de carga', '2025-10-24', '11:10:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 339.77, 0.00, 91.00, 0.00, 0.00, NULL, 1),
(10502, 1, 1, NULL, NULL, 'Hugo Rezende', '39905482213', '77677060689', NULL, 'Moto G50', 'Conector de carga', '2025-09-27', '20:35:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 145.99, 780.78, 0.00, 0.00, 0.00, NULL, 1),
(10503, 1, 1, NULL, NULL, 'Daniela Pires', '26929327947', '69096434940', NULL, 'Moto G10', 'Câmera frontal', '2025-10-17', '06:07:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 311.97, 215.68, 366.00, 0.00, 0.00, NULL, 1),
(10504, 1, 1, NULL, NULL, 'Gabriela Ramos', '33905828146', '68720311530', NULL, 'Asus Zenfone 6', 'Higienização geral', '2025-09-23', '12:19:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 328.74, 104.28, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10505, 1, 1, NULL, NULL, 'Carla Freitas', '62969936732', '99386557753', NULL, 'Samsung S10', 'Microfone', '2025-09-25', '01:38:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 1222.64, 0.00, 127.00, 0.00, 0.00, NULL, 1),
(10506, 1, 1, NULL, NULL, 'Felipe Teixeira', '14906952575', '93868024332', NULL, 'Samsung A20', 'Atualização de sistema', '2025-10-07', '09:36:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 109.24, 0.00, 556.43, 52.00, 0.00, 0.00, NULL, 1),
(10507, 1, 1, NULL, NULL, 'Nathalia Campos', '81915326045', '55905519923', NULL, 'Samsung A32', 'Conector de carga', '2025-10-23', '13:12:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 132.55, 59.67, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10508, 1, 1, NULL, NULL, 'Nicole Siqueira', '33944341433', '32445801700', NULL, 'Nokia 5.3', 'Higienização geral', '2025-07-28', '09:45:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 402.86, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10509, 1, 1, NULL, NULL, 'Camila Rocha', '90968085109', '15332545510', NULL, 'Samsung A32', 'Troca de bateria', '2025-09-14', '23:13:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 911.04, 0.00, 0.00, 0.00, NULL, 1),
(10510, 1, 1, NULL, NULL, 'Yasmin Duarte', '91976779592', '22555951952', NULL, 'Samsung A20', 'Recuperação de software', '2025-08-22', '17:23:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 108.68, 0.00, 508.84, 83.00, 0.00, 0.00, NULL, 1),
(10511, 1, 1, NULL, NULL, 'Isabela Monteiro', '24975208292', '45414092953', NULL, 'Samsung A20', 'Substituição gaveta SIM', '2025-10-16', '06:49:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 298.12, 0.00, 1030.00, 0.00, 0.00, NULL, 1),
(10512, 1, 1, NULL, NULL, 'Carla Freitas', '94983087061', '99831270810', NULL, 'Poco X3', 'Substituição flex power', '2025-07-08', '00:27:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 27.35, 0.00, 44.00, 0.00, 0.00, NULL, 1),
(10513, 1, 1, NULL, NULL, 'Anderson Brito', '27911838559', '66145029061', NULL, 'Samsung A20', 'Substituição flex sub', '2025-09-22', '16:13:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 36.93, 105.35, 23.74, 0.00, 0.00, 0.00, NULL, 1),
(10514, 1, 1, NULL, NULL, 'Carla Freitas', '35976629986', '24746155949', NULL, 'Samsung S21', 'Atualização de sistema', '2025-10-20', '05:46:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 933.60, 0.00, 422.15, 0.00, 0.00, 0.00, NULL, 1),
(10515, 1, 1, NULL, NULL, 'Gustavo Nunes', '43996666360', '77967940943', NULL, 'iPhone 11', 'Atualização de sistema', '2025-07-19', '12:38:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 51.10, 0.00, 0.00, 0.00, NULL, 1),
(10516, 1, 1, NULL, NULL, 'Tatiane Nogueira', '72965829850', '06736735628', NULL, 'Asus Zenfone 6', 'Tampa traseira', '2025-10-21', '17:05:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 53.67, 53.69, 111.65, 0.00, 0.00, 0.00, NULL, 1),
(10517, 1, 1, NULL, NULL, 'Juliana Prado', '94908774437', '14339268247', NULL, 'Samsung S21', 'Aplicação de película', '2025-08-29', '02:55:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 128.87, 1262.00, 0.00, 0.00, NULL, 1),
(10518, 1, 1, NULL, NULL, 'Luana Ribeiro', '65952709886', '38412015229', NULL, 'Poco X3', 'Tampa traseira', '2025-08-11', '14:40:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 445.84, 0.00, 0.00, 734.00, 0.00, 0.00, NULL, 1),
(10519, 1, 1, NULL, NULL, 'Elaine Alves', '14958821732', '80053694488', NULL, 'iPhone XR', 'Conector de carga', '2025-08-11', '15:56:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 521.95, 0.00, 0.00, 0.00, NULL, 1),
(10520, 1, 1, NULL, NULL, 'Rafael Costa', '19977530283', '35507332011', NULL, 'Asus Zenfone 6', 'Atualização de sistema', '2025-09-29', '07:57:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 311.62, 347.09, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10521, 1, 1, NULL, NULL, 'Tatiane Nogueira', '48910275777', '45042514060', NULL, 'Moto G50', 'Atualização de sistema', '2025-10-02', '20:12:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 965.84, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10522, 1, 1, NULL, NULL, 'Nathalia Campos', '60912591667', '51455325778', NULL, 'Realme 7', 'Conector de carga', '2025-07-11', '19:14:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 94.19, 0.00, 96.71, 302.00, 0.00, 0.00, NULL, 1),
(10523, 1, 1, NULL, NULL, 'Kleber Santana', '83915107594', '78438168072', NULL, 'Moto G10', 'Substituição gaveta SIM', '2025-08-12', '12:25:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 184.20, 0.00, 0.00, 222.00, 0.00, 0.00, NULL, 1),
(10524, 1, 1, NULL, NULL, 'Aline Souza', '33925088451', '48010378327', NULL, 'Moto G50', 'Troca de carcaça', '2025-08-16', '22:12:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 112.36, 1138.52, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10525, 1, 1, NULL, NULL, 'Gabriela Ramos', '22905842110', '90964150157', NULL, 'Redmi Note 10', 'Recuperação de software', '2025-09-16', '11:58:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 56.72, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10526, 1, 1, NULL, NULL, 'Felipe Teixeira', '99986246263', '96583390755', NULL, 'iPhone 12', 'Microfone', '2025-09-22', '00:03:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 228.24, 0.00, 237.31, 11.00, 0.00, 0.00, NULL, 1),
(10527, 1, 1, NULL, NULL, 'Gabriela Ramos', '45994381000', '50059025030', NULL, 'iPhone 11', 'Reparo Wi-Fi', '2025-07-09', '14:00:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 607.00, 0.00, 0.00, NULL, 1),
(10528, 1, 1, NULL, NULL, 'Pedro Almeida', '54956837534', '47757774577', NULL, 'Poco X3', 'Substituição flex sub', '2025-08-30', '13:18:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 1159.97, 28.68, 0.00, 118.00, 0.00, 0.00, NULL, 1),
(10529, 1, 1, NULL, NULL, 'Vinícius Moreira', '98986192782', '08742231452', NULL, 'Moto G50', 'Substituição gaveta SIM', '2025-07-21', '12:17:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 715.43, 621.83, 0.00, 0.00, 0.00, NULL, 1),
(10530, 1, 1, NULL, NULL, 'Thiago Martins', '16963354288', '33591348397', NULL, 'Samsung S21', 'Alto-falante', '2025-10-05', '10:53:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 925.00, 0.00, 0.00, NULL, 1),
(10531, 1, 1, NULL, NULL, 'Henrique Duarte', '70911853110', '43935941766', NULL, 'iPhone 13', 'Recuperação de software', '2025-10-16', '12:59:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 1357.75, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10532, 1, 1, NULL, NULL, 'Paulo César', '72942795181', '55681019784', NULL, 'Samsung S21', 'Substituição flex sub', '2025-08-08', '11:04:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 473.03, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10533, 1, 1, NULL, NULL, 'Juliana Prado', '65933328300', '07946109297', NULL, 'Samsung A20', 'Microfone', '2025-08-28', '05:14:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 284.14, 0.00, 666.65, 317.00, 0.00, 0.00, NULL, 1),
(10534, 1, 1, NULL, NULL, 'Gabriela Ramos', '48965998167', '13047270008', NULL, 'Moto G20', 'Conector de carga', '2025-09-09', '22:33:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 49.55, 2.11, 22.00, 0.00, 0.00, NULL, 1),
(10535, 1, 1, NULL, NULL, 'Maurício Torres', '86923718259', '27003886445', NULL, 'Redmi Note 10', 'Troca de bateria', '2025-07-12', '02:10:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 343.51, 745.49, 262.23, 0.00, 0.00, 0.00, NULL, 1),
(10536, 1, 1, NULL, NULL, 'Letícia Carvalho', '71914186656', '82660045617', NULL, 'Samsung S10', 'Lente da câmera', '2025-10-29', '21:19:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 276.70, 34.55, 117.00, 0.00, 0.00, NULL, 1),
(10537, 1, 1, NULL, NULL, 'Uelinton Moraes', '42924610088', '95695219545', NULL, 'Nokia 5.3', 'Atualização de sistema', '2025-10-29', '23:32:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 428.41, 0.00, 142.67, 470.00, 0.00, 0.00, NULL, 1),
(10538, 1, 1, NULL, NULL, 'Elaine Alves', '60944491519', '40139367763', NULL, 'Asus Zenfone 6', 'Aplicação de película', '2025-10-26', '19:33:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 812.56, 0.00, 179.54, 0.00, 0.00, 0.00, NULL, 1),
(10539, 1, 1, NULL, NULL, 'Ana Paula Silva', '61916823445', '16259786027', NULL, 'Moto G10', 'Substituição flex power', '2025-10-09', '08:04:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 811.03, 34.71, 535.28, 0.00, 0.00, 0.00, NULL, 1),
(10540, 1, 1, NULL, NULL, 'Queila Moraes', '40907611105', '48966569533', NULL, 'Moto G10', 'Lente da câmera', '2025-07-31', '01:07:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 358.00, 0.00, 0.00, NULL, 1),
(10541, 1, 1, NULL, NULL, 'Luana Ribeiro', '53974376197', '49692250946', NULL, 'iPhone 13', 'Alto-falante', '2025-07-08', '16:18:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 72.14, 221.50, 0.00, 126.00, 0.00, 0.00, NULL, 1),
(10542, 1, 1, NULL, NULL, 'Valéria Dias', '52950306039', '53707535935', NULL, 'iPhone 13', 'Troca de bateria', '2025-07-16', '20:59:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 104.80, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10543, 1, 1, NULL, NULL, 'Renan Tavares', '15996665662', '44776931444', NULL, 'Moto G50', 'Câmera frontal', '2025-09-23', '18:21:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 1039.44, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10544, 1, 1, NULL, NULL, 'Ana Paula Silva', '66981365958', '33493585799', NULL, 'Redmi Note 10', 'Limpeza interna', '2025-10-02', '10:14:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 1034.83, 162.72, 0.00, 0.00, 0.00, NULL, 1),
(10545, 1, 1, NULL, NULL, 'Rafael Costa', '79957141555', '65782268848', NULL, 'Samsung A20', 'Aplicação de película', '2025-10-29', '00:30:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 140.69, 0.00, 0.00, 103.00, 0.00, 0.00, NULL, 1),
(10546, 1, 1, NULL, NULL, 'Zé Roberto', '31900267490', '87440607739', NULL, 'Redmi Note 10', 'Troca de tela', '2025-08-05', '04:00:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 1351.00, 0.00, 0.00, NULL, 1),
(10547, 1, 1, NULL, NULL, 'Larissa Rezende', '46912380256', '14584691912', NULL, 'Realme 7', 'Reparo Wi-Fi', '2025-07-12', '12:48:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 171.63, 0.00, 365.00, 0.00, 0.00, NULL, 1),
(10548, 1, 1, NULL, NULL, 'Daniela Pires', '84970835509', '95907759395', NULL, 'Asus Zenfone 6', 'Substituição flex sub', '2025-08-25', '02:18:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 1455.98, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10549, 1, 1, NULL, NULL, 'Pedro Almeida', '14976495218', '61715064716', NULL, 'Nokia 5.3', 'Câmera traseira', '2025-08-29', '19:40:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 65.21, 0.00, 155.12, 44.00, 0.00, 0.00, NULL, 1),
(10550, 1, 1, NULL, NULL, 'Henrique Duarte', '47908421868', '78277528757', NULL, 'iPhone 13', 'Substituição flex sub', '2025-09-02', '03:43:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 1481.92, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10551, 1, 1, NULL, NULL, 'Rodrigo Barros', '56990763655', '47148117209', NULL, 'Moto G10', 'Câmera traseira', '2025-09-21', '14:39:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 1125.41, 0.00, 0.00, 0.00, NULL, 1),
(10552, 1, 1, NULL, NULL, 'Zé Roberto', '55987190276', '21059323879', NULL, 'Samsung A20', 'Microfone', '2025-07-23', '10:00:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 1147.75, 0.00, 0.00, 0.00, NULL, 1),
(10553, 1, 1, NULL, NULL, 'Nathalia Campos', '83944003364', '95108725623', NULL, 'Moto G10', 'Lente da câmera', '2025-10-22', '16:57:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 1078.25, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10554, 1, 1, NULL, NULL, 'Patrícia Lima', '73906171880', '99473303110', NULL, 'iPhone 11', 'Alto-falante', '2025-07-24', '18:48:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 279.77, 0.00, 0.00, 0.00, NULL, 1),
(10555, 1, 1, NULL, NULL, 'Larissa Rezende', '17945279868', '87684262085', NULL, 'Redmi Note 10', 'Recuperação de software', '2025-10-01', '19:44:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 175.85, 0.00, 100.38, 0.00, 0.00, 0.00, NULL, 1),
(10556, 1, 1, NULL, NULL, 'Aline Souza', '27963536100', '92746358077', NULL, 'Samsung S21', 'Câmera frontal', '2025-10-01', '04:18:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 425.25, 0.00, 181.00, 595.00, 0.00, 0.00, NULL, 1),
(10557, 1, 1, NULL, NULL, 'Felipe Teixeira', '77960245191', '28266082664', NULL, 'iPhone 13', 'Câmera frontal', '2025-08-30', '21:22:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 320.69, 0.00, 341.82, 0.00, 0.00, 0.00, NULL, 1),
(10558, 1, 1, NULL, NULL, 'Aline Souza', '28904721470', '89755016923', NULL, 'Redmi Note 8', 'Microfone', '2025-07-07', '01:19:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 485.55, 0.00, 359.48, 182.00, 0.00, 0.00, NULL, 1),
(10559, 1, 1, NULL, NULL, 'Aline Souza', '23946147218', '14970042665', NULL, 'Samsung A32', 'Tampa traseira', '2025-08-26', '03:08:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 435.41, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10560, 1, 1, NULL, NULL, 'João Lucas', '45976466161', '95153587354', NULL, 'Redmi Note 10', 'Substituição flex power', '2025-08-01', '21:19:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 221.90, 0.00, 1179.09, 0.00, 0.00, 0.00, NULL, 1),
(10561, 1, 1, NULL, NULL, 'João Lucas', '40926694365', '61989701068', NULL, 'Moto G50', 'Câmera traseira', '2025-07-10', '00:45:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 34.24, 191.18, 290.71, 0.00, 0.00, 0.00, NULL, 1),
(10562, 1, 1, NULL, NULL, 'Pamela Ferreira', '46949511360', '49624555780', NULL, 'Samsung S21', 'Limpeza interna', '2025-08-17', '16:12:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 62.24, 817.17, 0.00, 0.00, 0.00, NULL, 1),
(10563, 1, 1, NULL, NULL, 'Gustavo Nunes', '24980208960', '10096963841', NULL, 'Nokia 5.3', 'Substituição gaveta SIM', '2025-10-06', '07:40:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 407.10, 172.69, 64.80, 0.00, 0.00, 0.00, NULL, 1),
(10564, 1, 1, NULL, NULL, 'Hugo Rezende', '64906874497', '95752671528', NULL, 'Moto G20', 'Câmera frontal', '2025-08-13', '19:33:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 920.00, 0.00, 0.00, NULL, 1),
(10565, 1, 1, NULL, NULL, 'Rodrigo Barros', '77972864646', '41930812289', NULL, 'Redmi Note 8', 'Higienização geral', '2025-08-30', '12:03:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 244.93, 988.60, 0.00, 0.00, 0.00, NULL, 1),
(10566, 1, 1, NULL, NULL, 'Thiago Martins', '31997112708', '85534616518', NULL, 'Samsung A20', 'Atualização de sistema', '2025-10-08', '22:43:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 17.84, 150.98, 224.00, 0.00, 0.00, NULL, 1),
(10567, 1, 1, NULL, NULL, 'Ana Paula Silva', '47941808513', '61805053281', NULL, 'Poco X3', 'Câmera frontal', '2025-09-08', '19:05:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 258.31, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10568, 1, 1, NULL, NULL, 'Queila Moraes', '62903961594', '73219571121', NULL, 'Poco X3', 'Câmera frontal', '2025-09-05', '07:31:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 525.77, 47.98, 664.28, 0.00, 0.00, 0.00, NULL, 1),
(10569, 1, 1, NULL, NULL, 'Pamela Ferreira', '78995576037', '85722033132', NULL, 'Poco X3', 'Lente da câmera', '2025-10-03', '16:31:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 60.41, 443.72, 0.00, 0.00, 0.00, NULL, 1),
(10570, 1, 1, NULL, NULL, 'Nathalia Campos', '93984563016', '67359567046', NULL, 'Samsung S21', 'Limpeza interna', '2025-09-23', '13:21:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 878.82, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10571, 1, 1, NULL, NULL, 'Nathalia Campos', '30966817853', '53444523375', NULL, 'Samsung A20', 'Recuperação de software', '2025-10-04', '00:55:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 1310.51, 0.00, 0.00, 0.00, NULL, 1),
(10572, 1, 1, NULL, NULL, 'Luana Ribeiro', '43903208378', '68428008189', NULL, 'Moto G20', 'Substituição flex power', '2025-10-01', '08:49:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 961.58, 0.00, 0.00, 380.00, 0.00, 0.00, NULL, 1),
(10573, 1, 1, NULL, NULL, 'Fabio Fernandes', '39950249113', '55440215807', NULL, 'Nokia 5.3', 'Substituição flex power', '2025-10-18', '13:11:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 443.68, 400.49, 0.00, 368.00, 0.00, 0.00, NULL, 1),
(10574, 1, 1, NULL, NULL, 'Elaine Alves', '24980072491', '17684284680', NULL, 'iPhone 12', 'Câmera frontal', '2025-10-03', '09:30:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 233.87, 0.00, 1099.96, 0.00, 0.00, 0.00, NULL, 1),
(10575, 1, 1, NULL, NULL, 'Henrique Duarte', '80949994629', '66894040609', NULL, 'Samsung S10', 'Troca de tela', '2025-08-05', '04:51:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 382.01, 465.37, 0.00, 0.00, 0.00, NULL, 1),
(10576, 1, 1, NULL, NULL, 'Gabriela Ramos', '53964454903', '98136170463', NULL, 'Redmi Note 10', 'Troca de bateria', '2025-09-06', '22:17:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 1195.00, 0.00, 0.00, NULL, 1),
(10577, 1, 1, NULL, NULL, 'Elaine Alves', '88978269754', '67731397166', NULL, 'Nokia 5.3', 'Limpeza interna', '2025-07-11', '03:04:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 313.27, 491.72, 0.00, 0.00, 0.00, NULL, 1),
(10578, 1, 1, NULL, NULL, 'Aline Souza', '47924537232', '03597383123', NULL, 'Nokia 5.3', 'Alto-falante', '2025-09-28', '19:44:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 40.36, 214.89, 701.70, 0.00, 0.00, 0.00, NULL, 1),
(10579, 1, 1, NULL, NULL, 'Patrícia Lima', '79972657799', '45674258590', NULL, 'Samsung S10', 'Atualização de sistema', '2025-09-06', '11:39:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 107.43, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10580, 1, 1, NULL, NULL, 'Pamela Ferreira', '61941382387', '77993710396', NULL, 'Redmi Note 10', 'Reparo Wi-Fi', '2025-08-21', '13:59:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 1439.84, 0.00, 0.00, 0.00, NULL, 1),
(10581, 1, 1, NULL, NULL, 'Felipe Teixeira', '98947603473', '92820664609', NULL, 'Nokia 5.3', 'Lente da câmera', '2025-09-29', '18:23:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 399.44, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10582, 1, 1, NULL, NULL, 'Vinícius Moreira', '50974878795', '50850213582', NULL, 'Moto G10', 'Reparo Wi-Fi', '2025-07-26', '22:58:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 451.78, 833.82, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10583, 1, 1, NULL, NULL, 'Ana Paula Silva', '78975651871', '09291588418', NULL, 'iPhone XR', 'Câmera frontal', '2025-10-13', '02:41:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 224.20, 638.56, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10584, 1, 1, NULL, NULL, 'Fabio Fernandes', '73954264172', '61500917766', NULL, 'Moto G10', 'Substituição gaveta SIM', '2025-09-09', '01:39:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 650.77, 0.00, 357.00, 0.00, 0.00, NULL, 1),
(10585, 1, 1, NULL, NULL, 'Fabio Fernandes', '93957741066', '98139038105', NULL, 'Redmi Note 10', 'Lente da câmera', '2025-07-09', '17:15:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 570.00, 0.00, 0.00, NULL, 1),
(10586, 1, 1, NULL, NULL, 'Ingrid Falcão', '93960589518', '99369836170', NULL, 'iPhone 11', 'Reparo Wi-Fi', '2025-10-16', '04:31:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 761.00, 0.00, 0.00, NULL, 1),
(10587, 1, 1, NULL, NULL, 'Matheus Araújo', '37994757106', '21231008146', NULL, 'iPhone XR', 'Higienização geral', '2025-07-26', '02:18:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 124.60, 0.00, 475.00, 0.00, 0.00, NULL, 1),
(10588, 1, 1, NULL, NULL, 'Valéria Dias', '74929777376', '40845376351', NULL, 'Redmi Note 10', 'Conector de carga', '2025-08-02', '17:27:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 696.64, 0.00, 601.84, 0.00, 0.00, 0.00, NULL, 1),
(10589, 1, 1, NULL, NULL, 'Rafael Costa', '12951615365', '24110878399', NULL, 'Samsung A20', 'Atualização de sistema', '2025-09-24', '23:06:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 699.98, 0.00, 0.00, 0.00, NULL, 1),
(10590, 1, 1, NULL, NULL, 'Paulo César', '87971090697', '03279854135', NULL, 'Moto G50', 'Microfone', '2025-07-24', '16:15:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 334.84, 0.00, 0.00, 0.00, NULL, 1),
(10591, 1, 1, NULL, NULL, 'Gabriela Ramos', '68908936542', '22174311540', NULL, 'Samsung A32', 'Atualização de sistema', '2025-07-20', '17:10:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 353.97, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10592, 1, 1, NULL, NULL, 'Rodrigo Barros', '61963327406', '69118692722', NULL, 'Samsung A32', 'Troca de tela', '2025-07-05', '00:36:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 105.72, 633.12, 369.33, 0.00, 0.00, 0.00, NULL, 1),
(10593, 1, 1, NULL, NULL, 'Nicole Siqueira', '51901413529', '65771955944', NULL, 'iPhone XR', 'Reparo Wi-Fi', '2025-07-27', '06:36:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 450.49, 0.00, 831.66, 0.00, 0.00, 0.00, NULL, 1),
(10594, 1, 1, NULL, NULL, 'Henrique Duarte', '62970663154', '94673806740', NULL, 'Moto G10', 'Substituição flex sub', '2025-09-08', '19:58:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 745.40, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10595, 1, 1, NULL, NULL, 'Pedro Almeida', '37945614593', '56751299610', NULL, 'Moto G50', 'Aplicação de película', '2025-08-23', '19:01:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 57.84, 363.05, 0.00, 48.00, 0.00, 0.00, NULL, 1),
(10596, 1, 1, NULL, NULL, 'Hugo Rezende', '16980639203', '36098938465', NULL, 'iPhone 12', 'Atualização de sistema', '2025-10-03', '21:12:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 55.54, 0.00, 51.00, 0.00, 0.00, NULL, 1),
(10597, 1, 1, NULL, NULL, 'Anderson Brito', '76922624767', '32140309560', NULL, 'Moto G20', 'Reparo Wi-Fi', '2025-08-12', '17:43:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 873.95, 0.00, 0.00, 0.00, NULL, 1),
(10598, 1, 1, NULL, NULL, 'Hugo Rezende', '51902710651', '95469251355', NULL, 'Samsung A32', 'Conector de carga', '2025-07-15', '10:33:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 461.04, 0.00, 0.00, 283.00, 0.00, 0.00, NULL, 1),
(10599, 1, 1, NULL, NULL, 'Thiago Martins', '75906138094', '05350964743', NULL, 'Samsung A32', 'Câmera traseira', '2025-09-26', '19:17:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 387.53, 733.53, 0.00, 33.00, 0.00, 0.00, NULL, 1),
(10600, 1, 1, NULL, NULL, 'Rafael Costa', '14999534491', '37529039946', NULL, 'Samsung A20', 'Lente da câmera', '2025-10-22', '08:56:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 749.44, 0.00, 157.35, 247.00, 0.00, 0.00, NULL, 1),
(10601, 1, 1, NULL, NULL, 'Felipe Teixeira', '81995835671', '83376721399', NULL, 'iPhone 11', 'Câmera traseira', '2025-09-13', '12:46:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 123.92, 0.00, 199.67, 216.00, 0.00, 0.00, NULL, 1),
(10602, 1, 1, NULL, NULL, 'Aline Souza', '98960909988', '99179771098', NULL, 'iPhone 13', 'Alto-falante', '2025-10-28', '17:57:00', NULL, NULL, NULL, 'nenhum', 'cancelado', 'Gerado para teste', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(10603, 1, 1, NULL, NULL, 'Matheus Araújo', '83987066473', '11695969499', NULL, 'iPhone XR', 'Câmera traseira', '2025-08-31', '08:37:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 328.28, 0.00, 25.00, 0.00, 0.00, NULL, 1),
(10604, 1, 1, NULL, NULL, 'Luana Ribeiro', '37998612948', '03908043129', NULL, 'Moto G20', 'Substituição flex sub', '2025-10-15', '12:37:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 129.46, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10605, 1, 1, NULL, NULL, 'Rafael Costa', '27903773988', '33703071775', NULL, 'Samsung A20', 'Atualização de sistema', '2025-07-23', '06:00:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 847.48, 198.99, 0.00, 40.00, 0.00, 0.00, NULL, 1),
(10606, 1, 1, NULL, NULL, 'Vinícius Moreira', '28957029332', '10154619592', NULL, 'Samsung A20', 'Câmera traseira', '2025-07-05', '14:54:00', NULL, NULL, NULL, 'nenhum', 'concluido', 'Gerado para teste', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 614.61, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10608, 1, 1, NULL, NULL, 'Vinícius Moreira', '86926550482', '07458005334', NULL, 'Samsung S21', 'Substituição flex sub', '2025-07-04', '03:16:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 123.36, 0.00, 0.00, 0.00, NULL, 1),
(10609, 1, 1, NULL, NULL, 'Nathalia Campos', '63938443611', '05794159005', NULL, 'Moto G50', 'Lente da câmera', '2025-08-04', '22:40:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 222.05, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10610, 1, 1, NULL, NULL, 'Camila Rocha', '40930496447', '62947662529', NULL, 'Redmi Note 8', 'Substituição gaveta SIM', '2025-08-26', '01:23:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 57.00, 3.02, 0.00, 2.00, 0.00, 0.00, NULL, 1),
(10611, 1, 1, NULL, NULL, 'Wellington Silva', '89963745801', '80676945354', NULL, 'Redmi Note 8', 'Lente da câmera', '2025-10-24', '11:36:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 409.01, 360.67, 0.00, 302.00, 0.00, 0.00, NULL, 1),
(10612, 1, 1, NULL, NULL, 'Ingrid Falcão', '16974155867', '84693024556', NULL, 'Redmi Note 8', 'Atualização de sistema', '2025-07-03', '05:58:00', NULL, NULL, NULL, 'nenhum', 'aguardando_retirada', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(10613, 1, 1, NULL, NULL, 'Ana Paula Silva', '74998499412', '79304205997', NULL, 'Redmi Note 10', 'Aplicação de película', '2025-08-15', '18:26:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 759.45, 260.95, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10614, 1, 1, NULL, NULL, 'Queila Moraes', '69929701392', '32753538675', NULL, 'Moto G10', 'Substituição flex sub', '2025-09-30', '10:54:00', NULL, NULL, NULL, 'nenhum', 'concluido', '', NULL, '2025-10-30 14:16:09', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 898.00, 0.00, 0.00, NULL, 1),
(10615, 1, 1, NULL, 1003, 'Daniel Godoy', '(12) 98123-0003', '34567890123', 'Rua do Silo, 2600 — Engenho D’Água — Guaratinguetá/SP — CEP 12500-003', 'S21', 'Bateria', '2025-10-31', '16:54:00', NULL, '', '', 'nenhum', 'em_andamento', 'teste', NULL, '2025-10-31 23:54:35', '2025-11-07 13:31:39', 22.00, 0.00, 0.00, 0.00, 0.00, 10.00, 12.00, 'misto', 0),
(10616, 1, 1, NULL, 1003, 'Daniel Godoy', '(12) 98123-0003', '34567890123', 'Rua do Silo, 2600 — Engenho D’Água — Guaratinguetá/SP — CEP 12500-003', 'S21', 'Bateria', '2025-10-31', '16:54:00', NULL, '', '', 'nenhum', 'em_andamento', 'teste', NULL, '2025-10-31 23:54:35', '2025-11-07 13:31:39', 22.00, 0.00, 0.00, 0.00, 0.00, 10.00, 12.00, 'misto', 0),
(10617, 1, 1, NULL, 1008, 'Beatriz Souza', '(12) 98123-0008', '89012345678', 'Rua Bahia, 77 — Vila Paraíba — Guaratinguetá/SP — CEP 12500-008', 'a32', 'tela', '2025-10-31', '17:01:00', NULL, '', '', 'nenhum', 'em_andamento', '', NULL, '2025-11-01 00:01:37', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(10618, 1, 1, NULL, 1008, 'Beatriz Souza', '(12) 98123-0008', '89012345678', 'Rua Bahia, 77 — Vila Paraíba — Guaratinguetá/SP — CEP 12500-008', 'a32', 'tela', '2025-10-31', '17:01:00', NULL, '', '', 'nenhum', 'em_andamento', '', NULL, '2025-11-01 00:01:37', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(10619, 1, 1, NULL, 1008, 'Beatriz Souza', '(12) 98123-0008', '89012345678', 'Rua Bahia, 77 — Vila Paraíba — Guaratinguetá/SP — CEP 12500-008', 'teste', 'teste', '2025-10-31', '17:10:00', NULL, '', '', 'nenhum', 'em_andamento', '', NULL, '2025-10-31 20:10:45', '2025-11-07 13:31:39', 250.00, 0.00, 150.00, 100.00, 0.00, 0.00, 0.00, NULL, 0),
(10620, 1, 1, NULL, 1008, 'Beatriz Souza', '(12) 98123-0008', '89012345678', 'Rua Bahia, 77 — Vila Paraíba — Guaratinguetá/SP — CEP 12500-008', 'teste', 'teste', '2025-10-31', '17:10:00', NULL, '', '', 'nenhum', 'em_andamento', '', NULL, '2025-10-31 20:10:45', '2025-11-07 13:31:39', 250.00, 0.00, 150.00, 100.00, 0.00, 0.00, 0.00, NULL, 0),
(10621, 1, 1, NULL, 1008, 'Beatriz Souza', '(12) 98123-0008', '89012345678', 'Rua Bahia, 77 — Vila Paraíba — Guaratinguetá/SP — CEP 12500-008', 's21', 'tela', '2025-10-31', '17:18:00', NULL, '', '', 'nenhum', 'em_andamento', '', NULL, '2025-10-31 20:18:51', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(10622, 1, 1, NULL, 1008, 'Beatriz Souza', '(12) 98123-0008', '89012345678', 'Rua Bahia, 77 — Vila Paraíba — Guaratinguetá/SP — CEP 12500-008', '1', '1', '2025-10-31', '17:21:00', NULL, '', '', 'nenhum', 'em_andamento', '', NULL, '2025-10-31 20:21:09', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(10623, 1, 1, NULL, 1008, 'Beatriz Souza', '(12) 98123-0008', '89012345678', 'Rua Bahia, 77 — Vila Paraíba — Guaratinguetá/SP — CEP 12500-008', '1', '2', '2025-10-31', '17:25:00', NULL, '', '', 'nenhum', 'em_andamento', '', NULL, '2025-10-31 20:25:56', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(10624, 1, 1, NULL, 1008, 'Beatriz Souza', '(12) 98123-0008', '89012345678', 'Rua Bahia, 77 — Vila Paraíba — Guaratinguetá/SP — CEP 12500-008', '123', '123', '2025-10-31', '17:28:00', NULL, '', '', 'nenhum', 'em_andamento', '', NULL, '2025-10-31 20:28:45', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 'dinheiro', 0),
(10626, 1, 1, NULL, 1008, 'Beatriz Souza', '(12) 98123-0008', '89012345678', 'Rua Bahia, 77 — Vila Paraíba — Guaratinguetá/SP — CEP 12500-008', '12', '12', '2025-11-01', '10:58:00', NULL, '', '', 'nenhum', 'em_andamento', '', NULL, '2025-11-01 13:58:17', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(10627, 1, 1, NULL, 1008, 'Beatriz Souza', '(12) 98123-0008', '89012345678', 'Rua Bahia, 77 — Vila Paraíba — Guaratinguetá/SP — CEP 12500-008', 's24', 'tela', '2025-11-01', '11:06:00', NULL, '', '', 'nenhum', 'em_andamento', '', NULL, '2025-11-01 14:06:25', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(10628, 1, 1, NULL, 1008, 'Beatriz Souza', '(12) 98123-0008', '89012345678', 'Rua Bahia, 77 — Vila Paraíba — Guaratinguetá/SP — CEP 12500-008', 'S23', 'Tela', '2025-11-01', '11:07:00', NULL, '1-2-5-8', '', 'nenhum', 'em_andamento', '', NULL, '2025-11-01 14:07:42', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(10629, 1, 1, NULL, 1009, 'Carlos Eduardo', '(12) 98123-0009', '90123456789', 'Rua Goiás, 155 — Pedregulho — Guaratinguetá/SP — CEP 12500-009', 'S22', 'Tela', '2025-11-01', '11:09:00', NULL, '', '', 'nenhum', 'em_andamento', '', NULL, '2025-11-01 14:09:37', '2025-11-07 13:31:39', 450.00, 0.00, 200.00, 250.00, 0.00, 0.00, 0.00, NULL, 0),
(10630, 1, 1, NULL, 1008, 'Beatriz Souza', '(12) 98123-0008', '89012345678', 'Rua Bahia, 77 — Vila Paraíba — Guaratinguetá/SP — CEP 12500-008', 'S22', 'Bateria', '2025-11-01', '11:14:00', NULL, '1-4-5', 'teste', 'nenhum', 'em_andamento', '', NULL, '2025-11-01 14:15:15', '2025-11-07 13:31:39', 350.00, 0.00, 150.00, 200.00, 0.00, 0.00, 0.00, NULL, 0),
(10631, 1, 1, NULL, 1008, 'Beatriz Souza', '(12) 98123-0008', '89012345678', 'Rua Bahia, 77 — Vila Paraíba — Guaratinguetá/SP — CEP 12500-008', 'A32', 'Tela', '2025-11-01', '11:20:00', NULL, '1-2-5', '123456789teste', 'nenhum', 'em_andamento', 'Jogar no lixo', NULL, '2025-11-01 14:20:32', '2025-11-07 13:31:39', 220.00, 0.00, 100.00, 120.00, 0.00, 0.00, 0.00, NULL, 0),
(10632, 1, 1, NULL, 1008, 'Beatriz Souza', '(12) 98123-0008', '89012345678', 'Rua Bahia, 77 — Vila Paraíba — Guaratinguetá/SP — CEP 12500-008', 'J7 Prime', 'Tela', '2025-11-01', '11:25:00', NULL, '1-4-5-7-2', 'teste', 'nenhum', 'em_andamento', 'Descartar permanentemente', NULL, '2025-11-01 14:26:38', '2025-11-07 13:31:39', 350.00, 0.00, 150.00, 200.00, 0.00, 0.00, 0.00, NULL, 0),
(10633, 1, 1, NULL, 1008, 'Beatriz Souza', '(12) 98123-0008', '89012345678', 'Rua Bahia, 77 — Vila Paraíba — Guaratinguetá/SP — CEP 12500-008', 'J7 Prime', 'Tela', '2025-11-01', '11:31:00', NULL, '', '123', 'nenhum', 'aguardando_retirada', 'Descartar', NULL, '2025-11-01 14:31:24', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(10634, 1, 1, NULL, 1021, 'João Lucas de Castro Costa', '(12) 98196-4272', '48742330823', 'Rua Djanira dos Santos Villa Nova, 110 — Parque São Francisco III — Guaratinguetá/SP — CEP 12509-480', 'Mi 11 Lite', 'Trocar de celular', '2025-11-01', '11:36:00', NULL, '2-4-5-7-8', '', 'nenhum', 'aguardando_retirada', 'Vender iphone 15 / pc foda', NULL, '2025-11-01 14:37:05', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(10635, 1, 1, NULL, 1008, 'Beatriz Souza', '(12) 98123-0008', '89012345678', 'Rua Bahia, 77 — Vila Paraíba — Guaratinguetá/SP — CEP 12500-008', '21323', '3232', '2025-11-01', '11:38:00', NULL, '', '', 'nenhum', 'aguardando_retirada', '', NULL, '2025-11-01 14:38:16', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(10636, 1, 1, NULL, 1003, 'Daniel Godoy', '(12) 98123-0003', '34567890123', 'Rua do Silo, 2600 — Engenho D’Água — Guaratinguetá/SP — CEP 12500-003', 'teste', 'teste', '2025-11-01', '11:44:00', NULL, '1-5', '', 'nenhum', 'aguardando_retirada', '', NULL, '2025-11-01 14:44:52', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(10637, 1, 1, NULL, 1008, 'Beatriz Souza', '(12) 98123-0008', '89012345678', 'Rua Bahia, 77 — Vila Paraíba — Guaratinguetá/SP — CEP 12500-008', '12', '12', '2025-11-01', '11:49:00', NULL, '', '123', 'nenhum', 'aguardando_retirada', '', NULL, '2025-11-01 14:49:23', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(10638, 1, 1, NULL, 1008, 'Beatriz Souza', '(12) 98123-0008', '89012345678', 'Rua Bahia, 77 — Vila Paraíba — Guaratinguetá/SP — CEP 12500-008', '12', '12', '2025-11-01', '11:49:00', NULL, '', '', 'nenhum', 'aguardando_retirada', '12', NULL, '2025-11-01 14:49:55', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(10639, 1, 1, NULL, 1008, 'Beatriz Souza', '(12) 98123-0008', '89012345678', 'Rua Bahia, 77 — Vila Paraíba — Guaratinguetá/SP — CEP 12500-008', '22', '22', '2025-11-01', '11:51:00', NULL, '5', '', 'nenhum', 'aguardando_retirada', '22', NULL, '2025-11-01 14:52:07', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(10640, 1, 1, NULL, 1008, 'Beatriz Souza', '(12) 98123-0008', '89012345678', 'Rua Bahia, 77 — Vila Paraíba — Guaratinguetá/SP — CEP 12500-008', '22', '22', '2025-11-01', '11:52:00', NULL, '4-5-2-3-6-8', '', 'nenhum', 'aguardando_retirada', '', NULL, '2025-11-01 14:52:40', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(10641, 1, 1, NULL, 1008, 'Beatriz Souza', '(12) 98123-0008', '89012345678', 'Rua Bahia, 77 — Vila Paraíba — Guaratinguetá/SP — CEP 12500-008', '12', '12', '2025-11-01', '11:55:00', NULL, '2-4-5', '', 'nenhum', 'aguardando_retirada', '12', NULL, '2025-11-01 14:55:28', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 1),
(10642, 1, 1, NULL, 1022, 'Pamela Rodrigues', '12996309293', '38841047801', 'Rua Coronel Tamarindo, 525 — Pedreira — Guaratinguetá/SP — CEP 12503-020', 'G10', 'Tela', '2025-11-01', '11:55:00', NULL, '', '', 'nenhum', 'aguardando_retirada', 'Caiu na agua', NULL, '2025-11-01 14:59:07', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(10643, 1, 1, NULL, 1021, 'João Lucas de Castro Costa', '(12) 98196-4272', '48742330823', 'Rua Djanira dos Santos Villa Nova, 110 — Parque São Francisco III — Guaratinguetá/SP — CEP 12509-480', 'Mi 11 Lite', 'Bateria', '2025-11-03', '10:09:00', NULL, '', '', 'nenhum', 'aguardando_retirada', 'Ta ruim', NULL, '2025-11-03 13:09:44', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(10644, 1, 1, NULL, 1021, 'João Lucas de Castro Costa', '12981964272', '48742330823', 'Rua Djanira dos Santos Villa Nova, 110 — Parque São Francisco III — Guaratinguetá/SP — CEP 12509-480', 'Mi 11 Lite', 'Tela', '2025-11-03', '10:11:00', NULL, '', '', 'nenhum', 'aguardando_retirada', '', NULL, '2025-11-03 13:11:31', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(10645, 1, 1, NULL, 1021, 'João Lucas de Castro Costa', '12981895318', '48742330823', 'Rua Djanira dos Santos Villa Nova, 110 — Parque São Francisco III — Guaratinguetá/SP — CEP 12509-480', 'Mi 11 Lite', 'Tela', '2025-11-03', '10:12:00', NULL, '', '', 'nenhum', 'aguardando_retirada', '', NULL, '2025-11-03 13:12:45', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(10646, 1, 1, NULL, 1021, 'João Lucas de Castro Costa', '(12)98189-5318', '48742330823', 'Rua Djanira dos Santos Villa Nova, 110 — Parque São Francisco III — Guaratinguetá/SP — CEP 12509-480', 'Mi 11 Lite', 'Tela', '2025-11-03', '10:14:00', NULL, '', '', 'nenhum', 'aguardando_retirada', '', NULL, '2025-11-03 13:14:30', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(10647, 1, 1, NULL, 1021, 'João Lucas de Castro Costa', '(12)98189-5318', '48742330823', 'Rua Djanira dos Santos Villa Nova, 110 — Parque São Francisco III — Guaratinguetá/SP — CEP 12509-480', 'Mi 11 Lite', 'Bateria', '2025-11-04', '09:31:00', NULL, '', '', 'nenhum', 'aguardando_retirada', '', NULL, '2025-11-04 12:31:22', '2025-11-07 13:31:39', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(10648, 4, 3, NULL, 1023, 'Daniel Godoy', '12992438547', '51839043830', 'Rua Lima Barreto, 22 — Vila Bela — Guaratinguetá/SP — CEP 12522-530', 'S24', 'Tela', '2025-11-07', '12:02:00', '2025-11-07 17:13:24', '1', '123456789teste', 'nenhum', 'concluido', 'Teste', NULL, '2025-11-07 15:03:26', '2025-11-07 20:13:24', 150.00, 150.00, 0.00, 0.00, 0.00, 150.00, 0.00, 'pix', 1),
(10650, 4, 3, NULL, 1023, 'Daniel Godoy', '12992438547', '51839043830', 'Rua Lima Barreto, 22 — Vila Bela — Guaratinguetá/SP — CEP 12522-530', 'S24', 'Tela', '2025-11-08', '09:58:00', NULL, '', '', 'nenhum', 'aguardando_retirada', '', NULL, '2025-11-08 12:59:06', '2025-11-08 13:15:36', 0.00, 0.00, 0.00, 0.00, 0.00, 200.00, 300.00, NULL, 0),
(10651, 5, 4, NULL, 1034, 'joao lucas', '12981895318', '48742330823', 'Praça Conselheiro Rodrigues Alves, 158 — Centro — Guaratinguetá/SP — CEP 12500020', 'Mi 11 Lite', 'Tela', '2025-11-08', '10:13:00', '2025-11-08 10:42:40', '', '', 'nenhum', 'concluido', '', NULL, '2025-11-08 13:13:21', '2025-11-08 13:42:40', 250.00, 0.00, 0.00, 250.00, 0.00, 165.00, 250.00, 'credito', 1),
(10652, 5, 4, NULL, 1035, 'Daniel', '12992438547', '51839043830', 'Rua Lima Barreto, 22 — Vila Bela — Guaratinguetá/SP — CEP 12522530', 'S24', 'Bateria', '2025-11-08', '10:40:00', '2025-11-08 10:42:43', '', '', 'nenhum', 'concluido', '', NULL, '2025-11-08 13:40:43', '2025-11-08 13:42:43', 200.00, 0.00, 0.00, 0.00, 200.00, 150.00, 200.00, 'debito', 1);
INSERT INTO `ordens_servico` (`id`, `tenant_id`, `shop_id`, `responsavel_id`, `client_id`, `nome`, `telefone`, `cpf`, `endereco`, `modelo`, `servico`, `data_entrada`, `hora_entrada`, `data_conclusao`, `senha_padrao`, `senha_escrita`, `pagamento_tipo`, `status`, `observacao`, `pdf_path`, `criado_em`, `atualizado_em`, `valor_total`, `valor_pix`, `valor_dinheiro`, `valor_credito`, `valor_debito`, `valor_dinheiro_pix`, `valor_cartao`, `metodo_pagamento`, `pago`) VALUES
(10653, 4, 3, 7, 1036, 'João Lucas', '12981895318', '48742330823', 'Rua Djanira dos Santos Villa Nova, 110 — Parque São Francisco III — Guaratinguetá/SP — CEP 12509-480', 'Mi 11 Lite', 'Tela', '2025-11-08', '11:25:00', '2025-11-10 15:34:00', '', '', 'nenhum', 'concluido', 'Teste', NULL, '2025-11-08 14:26:09', '2025-11-10 18:34:00', 250.00, 0.00, 0.00, 0.00, 250.00, 120.00, 250.00, 'debito', 1),
(10654, 4, 3, 8, 1023, 'Daniel Godoy', '12992438547', '51839043830', 'Rua Lima Barreto, 22 — Vila Bela — Guaratinguetá/SP — CEP 12522-530', 'S24', 'Bateria', '2025-11-10', '14:48:00', '2025-11-10 14:49:35', '', '', 'nenhum', 'concluido', '', NULL, '2025-11-10 17:49:01', '2025-11-10 17:49:35', 300.00, 0.00, 0.00, 0.00, 300.00, 200.00, 300.00, 'debito', 1),
(10655, 4, 3, NULL, 1023, 'Daniel Godoy', '12992438547', '51839043830', 'Rua Lima Barreto, 22 — Vila Bela — Guaratinguetá/SP — CEP 12522-530', 'S24', 'Tela', '2025-11-10', '15:38:00', NULL, '', '', 'nenhum', 'pendente', '', NULL, '2025-11-10 18:39:01', '2025-11-10 18:39:01', 220.00, 0.00, 0.00, 0.00, 0.00, 220.00, 0.00, NULL, 0),
(10656, 4, 3, NULL, 1023, 'Daniel Godoy', '12992438547', '51839043830', 'Rua Lima Barreto, 22 — Vila Bela — Guaratinguetá/SP — CEP 12522-530', 'S24', 'Bateria', '2025-11-10', '15:39:00', NULL, '', '', 'nenhum', 'pendente', '', NULL, '2025-11-10 18:39:48', '2025-11-10 18:39:48', 500.00, 0.00, 0.00, 0.00, 0.00, 200.00, 300.00, NULL, 0),
(10657, 4, 3, NULL, 1023, 'Daniel Godoy', '12992438547', '51839043830', 'Rua Lima Barreto, 22 — Vila Bela — Guaratinguetá/SP — CEP 12522-530', 'S24', 'Tela', '2025-11-10', '15:40:00', NULL, '', '', 'nenhum', 'pendente', '', NULL, '2025-11-10 18:40:13', '2025-11-10 18:40:13', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(10664, 4, 3, NULL, 1023, 'Daniel Godoy', '12992438547', '51839043830', 'Rua Lima Barreto, 22 — Vila Bela — Guaratinguetá/SP — CEP 12522-530', 'S24', 'Tela', '2025-11-10', '16:14:00', NULL, '', '', 'nenhum', 'pendente', '', NULL, '2025-11-10 19:15:02', '2025-11-10 19:15:02', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(10665, 4, 3, NULL, 1023, 'Daniel Godoy', '12992438547', '51839043830', 'Rua Lima Barreto, 22 — Vila Bela — Guaratinguetá/S...', 'S24', 'Tela', '2025-11-10', '16:14:00', NULL, 'nenhum', NULL, NULL, 'pendente', NULL, NULL, '2025-11-10 19:15:02', '2025-11-10 19:15:02', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(10666, 4, 3, NULL, 1023, 'Daniel Godoy', '12992438547', '51839043830', 'Rua Lima Barreto, 22 — Vila Bela — Guaratinguetá/S...', 'S24', 'Tela', '2025-11-10', '16:14:00', NULL, 'nenhum', NULL, NULL, 'pendente', NULL, NULL, '2025-11-10 19:15:02', '2025-11-10 19:15:02', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(10667, 4, 3, NULL, 1023, 'Daniel Godoy', '12992438547', '51839043830', 'Rua Lima Barreto, 22 — Vila Bela — Guaratinguetá/S...', 'S24', 'Tela', '2025-11-10', '16:14:00', NULL, 'nenhum', NULL, NULL, 'pendente', NULL, NULL, '2025-11-10 19:15:02', '2025-11-10 19:15:02', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(10668, 4, 3, NULL, 1023, 'Daniel Godoy', '12992438547', '51839043830', 'Rua Lima Barreto, 22 — Vila Bela — Guaratinguetá/S...', 'S24', 'Tela', '2025-11-10', '16:14:00', NULL, 'nenhum', NULL, NULL, 'pendente', NULL, NULL, '2025-11-10 19:15:02', '2025-11-10 19:15:02', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(10669, 4, 3, NULL, 1023, 'Daniel Godoy', '12992438547', '51839043830', 'Rua Lima Barreto, 22 — Vila Bela — Guaratinguetá/S...', 'S24', 'Tela', '2025-11-10', '16:14:00', NULL, 'nenhum', NULL, NULL, 'pendente', NULL, NULL, '2025-11-10 19:15:02', '2025-11-10 19:15:02', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(10670, 4, 3, NULL, 1023, 'Daniel Godoy', '12992438547', '51839043830', 'Rua Lima Barreto, 22 — Vila Bela — Guaratinguetá/S...', 'S24', 'Tela', '2025-11-10', '16:14:00', NULL, 'nenhum', NULL, NULL, 'pendente', NULL, NULL, '2025-11-10 19:15:02', '2025-11-10 19:15:02', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(10671, 4, 3, NULL, 1023, 'Daniel Godoy', '12992438547', '51839043830', 'Rua Lima Barreto, 22 — Vila Bela — Guaratinguetá/S...', 'S24', 'Tela', '2025-11-10', '16:14:00', NULL, 'nenhum', NULL, NULL, 'pendente', NULL, NULL, '2025-11-10 19:15:02', '2025-11-10 19:15:02', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(10672, 4, 3, NULL, 1023, 'Daniel Godoy', '12992438547', '51839043830', 'Rua Lima Barreto, 22 — Vila Bela — Guaratinguetá/S...', 'S24', 'Tela', '2025-11-10', '16:14:00', NULL, 'nenhum', NULL, NULL, 'pendente', NULL, NULL, '2025-11-10 19:15:02', '2025-11-10 19:15:02', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(10673, 4, 3, NULL, 1023, 'Daniel Godoy', '12992438547', '51839043830', 'Rua Lima Barreto, 22 — Vila Bela — Guaratinguetá/S...', 'S24', 'Tela', '2025-11-10', '16:14:00', NULL, 'nenhum', NULL, NULL, 'pendente', NULL, NULL, '2025-11-10 19:15:02', '2025-11-10 19:15:02', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(10674, 4, 3, NULL, 1023, 'Daniel Godoy', '12992438547', '51839043830', 'Rua Lima Barreto, 22 — Vila Bela — Guaratinguetá/S...', 'S24', 'Tela', '2025-11-10', '16:14:00', NULL, 'nenhum', NULL, NULL, 'pendente', NULL, NULL, '2025-11-10 19:15:02', '2025-11-10 19:15:02', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(10675, 4, 3, NULL, 1023, 'Daniel Godoy', '12992438547', '51839043830', 'Rua Lima Barreto, 22 — Vila Bela — Guaratinguetá/S...', 'S24', 'Tela', '2025-11-10', '16:14:00', NULL, 'nenhum', NULL, NULL, 'pendente', NULL, NULL, '2025-11-10 19:15:02', '2025-11-10 19:15:02', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(10676, 4, 3, NULL, 1023, 'Daniel Godoy', '12992438547', '51839043830', 'Rua Lima Barreto, 22 — Vila Bela — Guaratinguetá/S...', 'S24', 'Tela', '2025-11-10', '16:14:00', NULL, 'nenhum', NULL, NULL, 'pendente', NULL, NULL, '2025-11-10 19:15:02', '2025-11-10 19:15:02', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(10677, 4, 3, NULL, 1023, 'Daniel Godoy', '12992438547', '51839043830', 'Rua Lima Barreto, 22 — Vila Bela — Guaratinguetá/S...', 'S24', 'Tela', '2025-11-10', '16:14:00', NULL, 'nenhum', NULL, NULL, 'pendente', NULL, NULL, '2025-11-10 19:15:02', '2025-11-10 19:15:02', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(10678, 4, 3, NULL, 1023, 'Daniel Godoy', '12992438547', '51839043830', 'Rua Lima Barreto, 22 — Vila Bela — Guaratinguetá/S...', 'S24', 'Tela', '2025-11-10', '16:14:00', NULL, 'nenhum', NULL, NULL, 'pendente', NULL, NULL, '2025-11-10 19:15:02', '2025-11-10 19:15:02', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(10679, 4, 3, NULL, 1023, 'Daniel Godoy', '12992438547', '51839043830', 'Rua Lima Barreto, 22 — Vila Bela — Guaratinguetá/S...', 'S24', 'Tela', '2025-11-10', '16:14:00', NULL, 'nenhum', NULL, NULL, 'pendente', NULL, NULL, '2025-11-10 19:15:02', '2025-11-10 19:15:02', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(10680, 4, 3, NULL, 1023, 'Daniel Godoy', '12992438547', '51839043830', 'Rua Lima Barreto, 22 — Vila Bela — Guaratinguetá/S...', 'S24', 'Tela', '2025-11-10', '16:14:00', NULL, 'nenhum', NULL, NULL, 'pendente', NULL, NULL, '2025-11-10 19:15:02', '2025-11-10 19:15:02', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(10681, 4, 3, NULL, 1023, 'Daniel Godoy', '12992438547', '51839043830', 'Rua Lima Barreto, 22 — Vila Bela — Guaratinguetá/S...', 'S24', 'Tela', '2025-11-10', '16:14:00', NULL, 'nenhum', NULL, NULL, 'pendente', NULL, NULL, '2025-11-10 19:15:02', '2025-11-10 19:15:02', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(10682, 4, 3, NULL, 1023, 'Daniel Godoy', '12992438547', '51839043830', 'Rua Lima Barreto, 22 — Vila Bela — Guaratinguetá/S...', 'S24', 'Tela', '2025-11-10', '16:14:00', NULL, 'nenhum', NULL, NULL, 'pendente', NULL, NULL, '2025-11-10 19:15:02', '2025-11-10 19:15:02', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(10684, 4, 3, 7, 1023, 'Daniel Godoy', '12992438547', '51839043830', 'Rua Lima Barreto, 22 — Vila Bela — Guaratinguetá/S...', 'S24', 'Tela', '2025-11-10', '16:14:00', '2025-11-11 11:17:47', 'nenhum', NULL, NULL, 'concluido', NULL, NULL, '2025-11-10 19:15:02', '2025-11-11 14:17:47', 140.00, 0.00, 0.00, 0.00, 140.00, 0.00, 0.00, 'debito', 1),
(10685, 4, 3, NULL, 1023, 'Daniel Godoy', '12992438547', '51839043830', 'Rua Lima Barreto, 22 — Vila Bela — Guaratinguetá/SP — CEP 12522-530', 'S24', 'Bateria', '2025-11-11', '11:17:00', NULL, '', '', 'nenhum', 'pendente', '', NULL, '2025-11-11 14:20:36', '2025-11-11 14:20:36', 350.00, 0.00, 0.00, 0.00, 0.00, 150.00, 200.00, NULL, 0),
(10686, 4, 3, NULL, 1036, 'João Lucas', '12981895318', '48742330823', 'Rua Djanira dos Santos Villa Nova, 110 — Parque São Francisco III — Guaratinguetá/SP — CEP 12509-480', 'Mi 11 Lite', 'Tela', '2025-11-11', '11:43:00', NULL, '', '', 'nenhum', 'pendente', '', NULL, '2025-11-11 14:44:14', '2025-11-11 14:44:14', 930.00, 0.00, 0.00, 0.00, 0.00, 330.00, 600.00, NULL, 0),
(10687, 4, 3, NULL, 1033, 'V10', '12981964272', '12345678901', 'Praça Conselheiro Rodrigues Alves, 158 — Centro — Guaratinguetá/SP — CEP 12500020', 'iphone 12', 'tela', '2025-11-11', '11:46:00', NULL, '', '', 'nenhum', 'pendente', '', NULL, '2025-11-11 14:46:53', '2025-11-11 14:46:53', 350.00, 0.00, 0.00, 0.00, 0.00, 150.00, 200.00, NULL, 0),
(10688, 4, 3, NULL, 1033, 'V10', '12981964272', '12345678901', 'Praça Conselheiro Rodrigues Alves, 158 — Centro — Guaratinguetá/SP — CEP 12500020', 'Mi 11 Lite', 'Tela', '2025-11-11', '11:47:00', NULL, '', '', 'nenhum', 'pendente', '', NULL, '2025-11-11 14:47:32', '2025-11-11 14:47:32', 350.00, 0.00, 0.00, 0.00, 0.00, 150.00, 200.00, NULL, 0),
(10689, 4, 3, NULL, 1023, 'Daniel Godoy', '12992438547', '51839043830', 'Rua Lima Barreto, 22 — Vila Bela — Guaratinguetá/SP — CEP 12522-530', 'S24', 'Tela', '2025-11-11', '14:48:00', NULL, '', '123', 'nenhum', 'pendente', 'Teste', NULL, '2025-11-11 17:48:51', '2025-11-11 17:48:51', 0.00, 0.00, 0.00, 0.00, 0.00, 200.00, 300.00, NULL, 0),
(10690, 4, 3, NULL, 1023, 'Daniel Godoy', '12992438547', '51839043830', 'Rua Lima Barreto, 22 — Vila Bela — Guaratinguetá/SP — CEP 12522-530', 'S24', 'Tela', '2025-11-12', '14:34:00', NULL, '1-5-4-7', '', 'nenhum', 'pendente', 'teste', NULL, '2025-11-12 17:34:55', '2025-11-12 17:34:55', 0.00, 0.00, 0.00, 0.00, 0.00, 120.00, 150.00, NULL, 0),
(10691, 4, 3, NULL, 1023, 'Daniel Godoy', '12992438547', '51839043830', 'Rua Lima Barreto, 22 — Vila Bela — Guaratinguetá/SP — CEP 12522-530', 'S24', 'Tela', '2025-11-12', '14:35:00', NULL, '', 'teste', 'nenhum', 'pendente', 'teste', NULL, '2025-11-12 17:35:39', '2025-11-12 17:35:39', 0.00, 0.00, 0.00, 0.00, 0.00, 123.00, 12324.00, NULL, 0),
(10692, 4, 3, NULL, 1023, 'Daniel Godoy', '12992438547', '51839043830', 'Rua Lima Barreto, 22 — Vila Bela — Guaratinguetá/SP — CEP 12522-530', 'S24', 'Tela', '2025-11-12', '14:36:00', NULL, '1-4-8', '', 'nenhum', 'pendente', '', NULL, '2025-11-12 17:36:54', '2025-11-12 17:36:54', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(10693, 4, 3, NULL, 1023, 'Daniel Godoy', '12992438547', '51839043830', 'Rua Lima Barreto, 22 — Vila Bela — Guaratinguetá/SP — CEP 12522-530', 'S24', 'Tela', '2025-11-12', '16:51:00', NULL, '', '', 'nenhum', 'pendente', '', NULL, '2025-11-12 19:51:52', '2025-11-12 19:51:52', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(10694, 4, 3, 5, 1037, 'Pamela', '12996309293', '38841047801', 'Rua Coronel Tamarindo, 525 — Pedreira — Guaratinguetá/SP — CEP 12503-020', 'G10', 'Tela', '2025-11-13', '11:46:00', NULL, '', '', 'nenhum', 'pendente', 'Caiu na agua', NULL, '2025-11-13 14:48:15', '2025-11-14 19:59:49', 180.00, 0.00, 0.00, 0.00, 0.00, 180.00, 200.00, NULL, 0),
(10695, 4, 3, 5, 1023, 'Daniel Godoy', '12992438547', '51839043830', 'Rua Lima Barreto, 22 — Vila Bela — Guaratinguetá/SP — CEP 12522-530', 'S24', 'Tela', '2025-11-14', '11:17:00', NULL, '7-2-9-4-3-8-1-6-5', '', 'nenhum', 'pendente', 'Teste', NULL, '2025-11-14 14:18:38', '2025-11-14 19:37:30', 600.00, 10.00, 400.00, 10.00, 600.00, 400.00, 600.00, NULL, 0),
(10697, 4, 3, NULL, 1023, 'Daniel Godoy', '12992438547', '51839043830', 'Rua Lima Barreto, 22 — Vila Bela — Guaratinguetá/SP — CEP 12522-530', 'S24', 'Bateria', '2025-11-17', '10:51:00', NULL, '1-5-3-8-4-7-6-9-2', '', 'nenhum', 'pendente', '', NULL, '2025-11-17 13:55:20', '2025-11-17 13:55:20', 0.00, 0.00, 0.00, 0.00, 0.00, 150.00, 200.00, NULL, 0),
(10699, 4, 3, NULL, 1023, 'Daniel Godoy', '12992438547', '51839043830', 'Rua Lima Barreto, 22 — Vila Bela — Guaratinguetá/SP — CEP 12522-530', 'S24', 'Tela', '2025-11-17', '11:32:00', NULL, '', '', 'nenhum', 'pendente', '', NULL, '2025-11-17 14:33:03', '2025-11-17 14:33:03', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(10700, 4, 3, 5, 1036, 'João Lucas', '12981895318', '48742330823', 'Rua Djanira dos Santos Villa Nova, 110 — Parque São Francisco III — Guaratinguetá/SP — CEP 12509-480', 'Mi 11 Lite', 'Tela', '2025-11-17', '11:34:00', NULL, '', '', 'nenhum', 'em_andamento', '', NULL, '2025-11-17 14:36:13', '2025-11-21 19:35:16', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0),
(10701, 4, 3, 5, 1023, 'Daniel Godoy', '12992438547', '51839043830', 'Rua Lima Barreto, 22 — Vila Bela — Guaratinguetá/SP — CEP 12522-530', 'S24', 'Tela', '2025-11-19', '11:28:00', '2025-11-19 11:32:51', '1-4-2-5-7-3-6-8-9', '', 'nenhum', 'concluido', 'Teste', NULL, '2025-11-19 14:29:31', '2025-11-19 14:32:51', 200.00, 0.00, 200.00, 0.00, 0.00, 200.00, 250.00, 'dinheiro', 1);

--
-- Acionadores `ordens_servico`
--
DELIMITER $$
CREATE TRIGGER `trg_os_set_atualizado_d_bi` BEFORE INSERT ON `ordens_servico` FOR EACH ROW BEGIN
  IF NEW.atualizado_em IS NULL THEN
    SET NEW.atualizado_em = NOW();
  END IF;
  SET NEW.atualizado_d = DATE(NEW.atualizado_em);
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_os_set_atualizado_d_bu` BEFORE UPDATE ON `ordens_servico` FOR EACH ROW BEGIN
  IF NEW.atualizado_em IS NULL THEN
    SET NEW.atualizado_em = NOW();
  END IF;
  SET NEW.atualizado_d = DATE(NEW.atualizado_em);
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Estrutura para tabela `ordens_servico_logs`
--

CREATE TABLE `ordens_servico_logs` (
  `id` int(10) UNSIGNED NOT NULL,
  `tenant_id` int(11) NOT NULL,
  `shop_id` int(11) DEFAULT NULL,
  `os_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `acao` varchar(50) NOT NULL,
  `status_antigo` varchar(50) DEFAULT NULL,
  `status_novo` varchar(50) DEFAULT NULL,
  `metodo_pagamento` varchar(50) DEFAULT NULL,
  `valor_total` decimal(10,2) DEFAULT NULL,
  `criado_em` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `ordens_servico_logs`
--

INSERT INTO `ordens_servico_logs` (`id`, `tenant_id`, `shop_id`, `os_id`, `user_id`, `acao`, `status_antigo`, `status_novo`, `metodo_pagamento`, `valor_total`, `criado_em`) VALUES
(1, 4, 3, 10684, 7, 'atualizar_status', 'pendente', 'em_andamento', '', 0.00, '2025-11-10 20:22:39'),
(2, 4, 3, 10684, 7, 'atualizar_status', 'em_andamento', 'orcamento', '', 0.00, '2025-11-10 20:22:51'),
(3, 4, 3, 10683, 7, 'atualizar_status', 'pendente', 'em_andamento', '', 0.00, '2025-11-10 20:23:34'),
(4, 4, 3, 10683, 7, 'atualizar_status', 'em_andamento', 'orcamento', '', 0.00, '2025-11-10 20:26:07'),
(5, 4, 3, 10683, 7, 'atualizar_status', 'orcamento', 'em_andamento', '', 0.00, '2025-11-10 20:26:10'),
(6, 4, 3, 10683, 7, 'atualizar_status', 'em_andamento', 'pendente', '', 0.00, '2025-11-10 20:26:14'),
(7, 4, 3, 10683, 7, 'atualizar_status', 'pendente', 'orcamento', '', 0.00, '2025-11-10 20:26:17'),
(8, 4, 3, 10683, 7, 'atualizar_status', 'orcamento', 'cancelado', '', 0.00, '2025-11-10 20:26:21'),
(9, 4, 3, 10683, 7, 'atualizar_status', 'cancelado', 'em_andamento', '', 0.00, '2025-11-10 20:26:23'),
(10, 4, 3, 10683, 7, 'atualizar_status', 'em_andamento', 'cancelado', '', 0.00, '2025-11-10 20:26:24'),
(11, 4, 3, 10683, 7, 'atualizar_status', 'cancelado', 'em_andamento', '', 0.00, '2025-11-10 20:26:25'),
(12, 4, 3, 10683, 7, 'atualizar_status', 'em_andamento', 'cancelado', '', 0.00, '2025-11-10 20:26:26'),
(13, 4, 3, 10683, 7, 'atualizar_status', 'cancelado', 'em_andamento', '', 0.00, '2025-11-10 20:26:28'),
(14, 4, 3, 10683, 7, 'atualizar_status', 'em_andamento', 'cancelado', '', 0.00, '2025-11-10 20:26:30'),
(15, 4, 3, 10684, 7, 'atualizar_status', 'orcamento', 'pendente', '', 0.00, '2025-11-11 12:11:34'),
(16, 4, 3, 10684, 7, 'atualizar_status', 'pendente', 'em_andamento', '', 0.00, '2025-11-11 12:11:35'),
(17, 4, 3, 10684, 7, 'atualizar_status', 'em_andamento', 'pendente', '', 0.00, '2025-11-11 12:11:36'),
(18, 4, 3, 10684, 7, 'atualizar_status', 'pendente', 'em_andamento', '', 0.00, '2025-11-11 12:11:37'),
(19, 4, 3, 10684, 7, 'atualizar_status', 'em_andamento', 'pendente', '', 0.00, '2025-11-11 12:11:37'),
(20, 4, 3, 10684, 7, 'atualizar_status', 'pendente', 'em_andamento', '', 0.00, '2025-11-11 12:11:38'),
(21, 4, 3, 10684, 7, 'atualizar_status', 'em_andamento', 'pendente', '', 0.00, '2025-11-11 12:11:39'),
(22, 4, 3, 10684, 7, 'atualizar_status', 'pendente', 'em_andamento', '', 0.00, '2025-11-11 12:11:40'),
(23, 4, 3, 10684, 7, 'atualizar_status', 'em_andamento', 'pendente', '', 0.00, '2025-11-11 12:11:41'),
(24, 4, 3, 10684, 7, 'atualizar_status', 'pendente', 'em_andamento', '', 0.00, '2025-11-11 12:11:42'),
(25, 4, 3, 10684, 7, 'atualizar_status', 'em_andamento', 'pendente', '', 0.00, '2025-11-11 12:11:42'),
(26, 4, 3, 10684, 7, 'atualizar_status', 'pendente', 'em_andamento', '', 0.00, '2025-11-11 12:11:43'),
(27, 4, 3, 10684, 7, 'atualizar_status', 'em_andamento', 'pendente', '', 0.00, '2025-11-11 12:11:44'),
(28, 4, 3, 10684, 7, 'atualizar_status', 'pendente', 'em_andamento', '', 0.00, '2025-11-11 12:11:45'),
(29, 4, 3, 10684, 7, 'atualizar_status', 'em_andamento', 'pendente', '', 0.00, '2025-11-11 12:11:47'),
(30, 4, 3, 10684, 7, 'atualizar_status', 'pendente', 'em_andamento', '', 0.00, '2025-11-11 12:11:48'),
(31, 4, 3, 10684, 7, 'atualizar_status', 'em_andamento', 'pendente', '', 0.00, '2025-11-11 12:11:48'),
(32, 4, 3, 10684, 5, 'atualizar_status', 'pendente', 'concluido', 'dinheiro', 150.00, '2025-11-11 13:34:51'),
(33, 4, 3, 10684, 5, 'atualizar_status', 'concluido', 'concluido', 'debito', 2.00, '2025-11-11 13:35:03'),
(34, 4, 3, 10684, 5, 'atualizar_status', 'concluido', 'pendente', '', 0.00, '2025-11-11 13:36:31'),
(35, 4, 3, 10684, 5, 'atualizar_status', 'pendente', 'concluido', 'pix', 10.00, '2025-11-11 13:39:45'),
(36, 4, 3, 10684, 5, 'atualizar_status', 'concluido', 'pendente', '', 0.00, '2025-11-11 13:39:48'),
(37, 4, 3, 10684, 5, 'atualizar_status', 'pendente', 'concluido', 'dinheiro', 10.00, '2025-11-11 13:39:51'),
(38, 4, 3, 10684, 5, 'atualizar_status', 'concluido', 'pendente', '', 0.00, '2025-11-11 13:40:00'),
(39, 4, 3, 10684, 5, 'atualizar_status', 'pendente', 'concluido', 'pix', 1000.00, '2025-11-11 13:40:02'),
(40, 4, 3, 10684, 5, 'atualizar_status', 'concluido', 'pendente', '', 0.00, '2025-11-11 13:40:07'),
(41, 4, 3, 10684, 5, 'atualizar_status', 'pendente', 'concluido', 'debito', 1000.00, '2025-11-11 13:40:29'),
(42, 4, 3, 10684, 5, 'atualizar_status', 'concluido', 'concluido', 'debito', 10.00, '2025-11-11 13:40:34'),
(43, 4, 3, 10684, 5, 'atualizar_status', 'concluido', 'concluido', 'dinheiro', 150.00, '2025-11-11 13:40:47'),
(44, 4, 3, 10684, 5, 'atualizar_status', 'concluido', 'pendente', '', 0.00, '2025-11-11 13:51:32'),
(45, 4, 3, 10684, 5, 'atualizar_status', 'pendente', 'em_andamento', '', 0.00, '2025-11-11 14:01:35'),
(46, 4, 3, 10684, 5, 'atualizar_status', 'em_andamento', 'pendente', '', 0.00, '2025-11-11 14:01:36'),
(47, 4, 3, 10684, 5, 'atualizar_status', 'pendente', 'concluido', 'debito', 150.00, '2025-11-11 14:01:40'),
(48, 4, 3, 10684, 5, 'atualizar_status', 'concluido', 'em_andamento', '', 0.00, '2025-11-11 14:01:59'),
(49, 4, 3, 10684, 5, 'atualizar_status', 'em_andamento', 'concluido', 'debito', 150.00, '2025-11-11 14:02:01'),
(50, 4, 3, 10684, 5, 'atualizar_status', 'concluido', 'em_andamento', '', 0.00, '2025-11-11 14:02:04'),
(51, 4, 3, 10684, 5, 'atualizar_status', 'em_andamento', 'concluido', 'credito', 180.00, '2025-11-11 14:02:08'),
(52, 4, 3, 10684, 5, 'atualizar_status', 'concluido', 'pendente', '', 0.00, '2025-11-11 14:02:17'),
(53, 4, 3, 10684, 5, 'atualizar_status', 'pendente', 'concluido', 'credito', 180.00, '2025-11-11 14:02:19'),
(54, 4, 3, 10684, 5, 'atualizar_status', 'concluido', 'pendente', '', 0.00, '2025-11-11 14:02:28'),
(55, 4, 3, 10684, 5, 'atualizar_status', 'pendente', 'concluido', 'pix', 150.00, '2025-11-11 14:17:19'),
(56, 4, 3, 10684, 5, 'atualizar_status', 'concluido', 'pendente', '', 0.00, '2025-11-11 14:17:22'),
(57, 4, 3, 10684, 5, 'atualizar_status', 'pendente', 'concluido', 'debito', 140.00, '2025-11-11 14:17:47'),
(58, 4, 3, 10694, 5, 'atualizar_status', 'pendente', 'em_andamento', '', 0.00, '2025-11-14 12:45:34'),
(59, 4, 3, 10694, 8, 'atualizar_status', 'em_andamento', 'pendente', '', 0.00, '2025-11-14 13:41:20'),
(60, 4, 3, 10695, 5, 'atualizar_status', 'pendente', 'em_andamento', '', 0.00, '2025-11-14 14:24:21'),
(61, 4, 3, 10695, 5, 'atualizar_status', 'em_andamento', 'aguardando_retirada', '', 0.00, '2025-11-14 14:24:25'),
(62, 4, 3, 10695, 5, 'atualizar_status', 'aguardando_retirada', 'pendente', '', 0.00, '2025-11-14 14:24:28'),
(63, 4, 3, 10695, 5, 'atualizar_status', 'pendente', 'em_andamento', '', 0.00, '2025-11-14 14:24:32'),
(64, 4, 3, 10695, 5, 'atualizar_status', 'em_andamento', 'aguardando_retirada', '', 0.00, '2025-11-14 14:24:34'),
(65, 4, 3, 10695, 5, 'atualizar_status', 'aguardando_retirada', 'cancelado', '', 0.00, '2025-11-14 14:24:42'),
(66, 4, 3, 10695, 5, 'atualizar_status', 'cancelado', 'pendente', '', 0.00, '2025-11-14 14:24:48'),
(67, 4, 3, 10695, 5, 'atualizar_status', 'pendente', 'em_andamento', '', 0.00, '2025-11-14 14:24:49'),
(68, 4, 3, 10695, 5, 'atualizar_status', 'em_andamento', 'pendente', '', 0.00, '2025-11-14 14:24:50'),
(69, 4, 3, 10695, 5, 'atualizar_status', 'pendente', 'em_andamento', '', 0.00, '2025-11-14 14:27:22'),
(70, 5, 4, 10696, 6, 'atualizar_status', 'pendente', 'concluido', 'dinheiro', 150.00, '2025-11-14 16:31:57'),
(71, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'dinheiro', 150.00, '2025-11-14 16:31:59'),
(72, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'dinheiro', 150.00, '2025-11-14 16:32:01'),
(73, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'dinheiro', 150.00, '2025-11-14 16:32:03'),
(74, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'dinheiro', 150.00, '2025-11-14 16:32:05'),
(75, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'dinheiro', 150.00, '2025-11-14 16:32:07'),
(76, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'dinheiro', 150.00, '2025-11-14 16:32:09'),
(77, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'dinheiro', 150.00, '2025-11-14 16:32:11'),
(78, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'dinheiro', 150.00, '2025-11-14 16:32:13'),
(79, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'dinheiro', 150.00, '2025-11-14 16:32:15'),
(80, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'dinheiro', 150.00, '2025-11-14 16:32:18'),
(81, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'dinheiro', 150.00, '2025-11-14 16:32:20'),
(82, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'pix', 150.00, '2025-11-14 16:32:22'),
(83, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'pendente', '', 0.00, '2025-11-14 16:32:24'),
(84, 5, 4, 10696, 6, 'atualizar_status', 'pendente', 'concluido', 'dinheiro', 15000.00, '2025-11-14 16:32:24'),
(85, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'dinheiro', 15000.00, '2025-11-14 16:32:26'),
(86, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'dinheiro', 15000.00, '2025-11-14 16:32:28'),
(87, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'dinheiro', 15000.00, '2025-11-14 16:32:30'),
(88, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'dinheiro', 15000.00, '2025-11-14 16:32:32'),
(89, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'dinheiro', 15000.00, '2025-11-14 16:32:34'),
(90, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'dinheiro', 15000.00, '2025-11-14 16:32:36'),
(91, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'dinheiro', 15000.00, '2025-11-14 16:32:38'),
(92, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'dinheiro', 15000.00, '2025-11-14 16:32:40'),
(93, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'pix', 15000.00, '2025-11-14 16:32:42'),
(94, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'pix', 15000.00, '2025-11-14 16:32:44'),
(95, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'pix', 15000.00, '2025-11-14 16:32:47'),
(96, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'pix', 15000.00, '2025-11-14 16:32:49'),
(97, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'pix', 15000.00, '2025-11-14 16:32:51'),
(98, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'pix', 15000.00, '2025-11-14 16:32:53'),
(99, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'dinheiro', 15000.00, '2025-11-14 16:32:55'),
(100, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'dinheiro', 15000.00, '2025-11-14 16:32:57'),
(101, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'dinheiro', 15000.00, '2025-11-14 16:32:59'),
(102, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'cancelado', '', 0.00, '2025-11-14 16:33:01'),
(103, 5, 4, 10696, 6, 'atualizar_status', 'cancelado', 'orcamento', '', 0.00, '2025-11-14 16:33:01'),
(104, 5, 4, 10696, 6, 'atualizar_status', 'orcamento', 'aguardando_retirada', '', 0.00, '2025-11-14 16:33:01'),
(105, 5, 4, 10696, 6, 'atualizar_status', 'aguardando_retirada', 'pendente', '', 0.00, '2025-11-14 16:33:03'),
(106, 5, 4, 10696, 6, 'atualizar_status', 'pendente', 'concluido', 'dinheiro', 150.00, '2025-11-14 16:33:03'),
(107, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'pix', 150.00, '2025-11-14 16:33:06'),
(108, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'dinheiro', 150.00, '2025-11-14 16:33:08'),
(109, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'pix', 150.00, '2025-11-14 16:33:10'),
(110, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'debito', 180.00, '2025-11-14 16:33:12'),
(111, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'credito', 180.00, '2025-11-14 16:33:14'),
(112, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'credito', 180.00, '2025-11-14 16:33:16'),
(113, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'credito', 180.00, '2025-11-14 16:33:18'),
(114, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'debito', 180.00, '2025-11-14 16:33:20'),
(115, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'debito', 180.00, '2025-11-14 16:33:22'),
(116, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'credito', 180.00, '2025-11-14 16:33:24'),
(117, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'dinheiro', 150.00, '2025-11-14 16:33:26'),
(118, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'pix', 150.00, '2025-11-14 16:33:28'),
(119, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'debito', 180.00, '2025-11-14 16:33:30'),
(120, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'credito', 180.00, '2025-11-14 16:33:32'),
(121, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'dinheiro', 150.00, '2025-11-14 16:33:34'),
(122, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'pix', 150.00, '2025-11-14 16:33:36'),
(123, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'dinheiro', 150.00, '2025-11-14 16:33:38'),
(124, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'credito', 180.00, '2025-11-14 16:33:40'),
(125, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'em_andamento', '', 0.00, '2025-11-14 16:35:33'),
(126, 5, 4, 10696, 6, 'atualizar_status', 'em_andamento', 'concluido', 'dinheiro', 150.00, '2025-11-14 16:41:01'),
(127, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'dinheiro', 150.00, '2025-11-14 16:41:03'),
(128, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'pix', 150.00, '2025-11-14 16:41:05'),
(129, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'pix', 150.00, '2025-11-14 16:41:07'),
(130, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'debito', 180.00, '2025-11-14 16:41:09'),
(131, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'credito', 180.00, '2025-11-14 16:41:11'),
(132, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'cancelado', '', 0.00, '2025-11-14 16:41:13'),
(133, 5, 4, 10696, 6, 'atualizar_status', 'cancelado', 'concluido', 'pix', 150.00, '2025-11-14 16:41:13'),
(134, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'aguardando_retirada', '', 0.00, '2025-11-14 16:41:15'),
(135, 5, 4, 10696, 6, 'atualizar_status', 'aguardando_retirada', 'aguardando_retirada', '', 0.00, '2025-11-14 16:41:17'),
(136, 5, 4, 10696, 6, 'atualizar_status', 'aguardando_retirada', 'pendente', '', 0.00, '2025-11-14 16:41:50'),
(137, 5, 4, 10696, 6, 'atualizar_status', 'pendente', 'em_andamento', '', 0.00, '2025-11-14 16:41:52'),
(138, 5, 4, 10696, 6, 'atualizar_status', 'em_andamento', 'aguardando_retirada', '', 0.00, '2025-11-14 16:42:02'),
(139, 5, 4, 10696, 6, 'atualizar_status', 'aguardando_retirada', 'orcamento', '', 0.00, '2025-11-14 16:42:04'),
(140, 5, 4, 10696, 6, 'atualizar_status', 'orcamento', 'concluido', 'dinheiro', 150.00, '2025-11-14 17:04:13'),
(141, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'dinheiro', 150.00, '2025-11-14 17:04:15'),
(142, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'dinheiro', 150.00, '2025-11-14 17:04:17'),
(143, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'dinheiro', 150.00, '2025-11-14 17:04:19'),
(144, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'dinheiro', 150.00, '2025-11-14 17:04:21'),
(145, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'dinheiro', 150.00, '2025-11-14 17:04:23'),
(146, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'dinheiro', 150.00, '2025-11-14 17:04:25'),
(147, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'dinheiro', 150.00, '2025-11-14 17:04:27'),
(148, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'dinheiro', 150.00, '2025-11-14 17:04:29'),
(149, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'dinheiro', 150.00, '2025-11-14 17:04:31'),
(150, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'pix', 150.00, '2025-11-14 17:04:33'),
(151, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'pix', 150.00, '2025-11-14 17:04:35'),
(152, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'pix', 150.00, '2025-11-14 17:04:37'),
(153, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'pix', 150.00, '2025-11-14 17:04:39'),
(154, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'pix', 150.00, '2025-11-14 17:04:41'),
(155, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'pix', 150.00, '2025-11-14 17:04:44'),
(156, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'debito', 180.00, '2025-11-14 17:04:46'),
(157, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'dinheiro', 150.00, '2025-11-14 17:04:48'),
(158, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'pix', 150.00, '2025-11-14 17:04:50'),
(159, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'pendente', '', 0.00, '2025-11-14 17:04:57'),
(160, 5, 4, 10696, 6, 'atualizar_status', 'pendente', 'concluido', 'dinheiro', 150.00, '2025-11-14 17:05:18'),
(161, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'credito', 180.00, '2025-11-14 17:05:20'),
(162, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'debito', 180.00, '2025-11-14 17:05:22'),
(163, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'pix', 150.00, '2025-11-14 17:05:24'),
(164, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'debito', 180.00, '2025-11-14 17:05:27'),
(165, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'credito', 180.00, '2025-11-14 17:05:29'),
(166, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'dinheiro', 150.00, '2025-11-14 17:05:31'),
(167, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'pix', 150.00, '2025-11-14 17:05:33'),
(168, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'pendente', '', 0.00, '2025-11-14 17:05:35'),
(169, 5, 4, 10696, 6, 'atualizar_status', 'pendente', 'pendente', '', 0.00, '2025-11-14 17:05:37'),
(170, 5, 4, 10696, 6, 'atualizar_status', 'pendente', 'concluido', 'pix', 150.00, '2025-11-14 17:05:42'),
(171, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'pendente', '', 0.00, '2025-11-14 17:05:49'),
(172, 5, 4, 10696, 6, 'atualizar_status', 'pendente', 'concluido', 'credito', 180.00, '2025-11-14 17:05:54'),
(173, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'pendente', '', 0.00, '2025-11-14 17:06:01'),
(174, 5, 4, 10696, 6, 'atualizar_status', 'pendente', 'em_andamento', '', 0.00, '2025-11-14 17:07:13'),
(175, 4, 3, 10695, 5, 'atualizar_status', 'em_andamento', 'concluido', 'pix', 400.00, '2025-11-14 18:21:46'),
(176, 4, 3, 10695, 5, 'atualizar_status', 'concluido', 'pendente', '', 0.00, '2025-11-14 18:21:47'),
(177, 4, 3, 10695, 5, 'atualizar_status', 'pendente', 'concluido', 'pix', 400.00, '2025-11-14 18:29:17'),
(178, 4, 3, 10695, 5, 'atualizar_status', 'concluido', 'pendente', '', 0.00, '2025-11-14 18:29:18'),
(179, 4, 3, 10695, 5, 'atualizar_status', 'pendente', 'concluido', 'debito', 600.00, '2025-11-14 18:29:41'),
(180, 4, 3, 10695, 5, 'atualizar_status', 'concluido', 'pendente', '', 0.00, '2025-11-14 18:29:42'),
(181, 4, 3, 10695, 5, 'atualizar_status', 'pendente', 'concluido', 'pix', 400.00, '2025-11-14 18:30:14'),
(182, 4, 3, 10695, 5, 'atualizar_status', 'concluido', 'pendente', '', 0.00, '2025-11-14 18:30:16'),
(183, 4, 3, 10695, 5, 'atualizar_status', 'pendente', 'concluido', 'pix', 400.00, '2025-11-14 18:33:25'),
(184, 4, 3, 10695, 5, 'atualizar_status', 'concluido', 'pendente', '', 0.00, '2025-11-14 18:33:26'),
(185, 4, 3, 10695, 5, 'atualizar_status', 'pendente', 'concluido', 'pix', 400.00, '2025-11-14 18:44:14'),
(186, 4, 3, 10695, 5, 'atualizar_status', 'concluido', 'pendente', '', 0.00, '2025-11-14 18:44:15'),
(187, 4, 3, 10695, 5, 'atualizar_status', 'pendente', 'concluido', 'debito', 600.00, '2025-11-14 19:00:14'),
(188, 4, 3, 10695, 5, 'atualizar_status', 'concluido', 'pendente', '', 0.00, '2025-11-14 19:00:15'),
(189, 4, 3, 10695, 5, 'atualizar_status', 'pendente', 'concluido', 'pix', 400.00, '2025-11-14 19:00:17'),
(190, 4, 3, 10695, 5, 'atualizar_status', 'concluido', 'pendente', '', 0.00, '2025-11-14 19:00:18'),
(191, 4, 3, 10695, 5, 'atualizar_status', 'pendente', 'concluido', 'credito', 600.00, '2025-11-14 19:00:20'),
(192, 4, 3, 10695, 5, 'atualizar_status', 'concluido', 'pendente', '', 0.00, '2025-11-14 19:00:21'),
(193, 4, 3, 10695, 5, 'atualizar_status', 'pendente', 'concluido', 'pix', 150.00, '2025-11-14 19:00:27'),
(194, 4, 3, 10695, 5, 'atualizar_status', 'concluido', 'pendente', '', 0.00, '2025-11-14 19:00:29'),
(195, 4, 3, 10695, 5, 'atualizar_status', 'pendente', 'concluido', 'pix+dinheiro+credito+debito', 40.00, '2025-11-14 19:00:36'),
(196, 4, 3, 10695, 5, 'atualizar_status', 'concluido', 'pendente', '', 0.00, '2025-11-14 19:00:37'),
(197, 4, 3, 10695, 5, 'atualizar_status', 'pendente', 'concluido', 'debito', 600.00, '2025-11-14 19:00:39'),
(198, 4, 3, 10695, 5, 'atualizar_status', 'concluido', 'em_andamento', '', 0.00, '2025-11-14 19:33:19'),
(199, 4, 3, 10695, 5, 'atualizar_status', 'em_andamento', 'pendente', '', 0.00, '2025-11-14 19:33:22'),
(200, 4, 3, 10695, 5, 'atualizar_status', 'pendente', 'concluido', 'dinheiro', 400.00, '2025-11-14 19:33:27'),
(201, 4, 3, 10694, 5, 'atualizar_status', 'pendente', 'concluido', 'debito', 200.00, '2025-11-14 19:36:25'),
(202, 4, 3, 10694, 5, 'atualizar_status', 'concluido', 'pendente', '', 0.00, '2025-11-14 19:37:10'),
(203, 4, 3, 10695, 5, 'atualizar_status', 'concluido', 'pendente', '', 0.00, '2025-11-14 19:37:13'),
(204, 4, 3, 10695, 5, 'atualizar_status', 'pendente', 'concluido', 'debito', 600.00, '2025-11-14 19:37:20'),
(205, 4, 3, 10695, 5, 'atualizar_status', 'concluido', 'pendente', '', 0.00, '2025-11-14 19:37:30'),
(206, 4, 3, 10694, 5, 'atualizar_status', 'pendente', 'concluido', 'dinheiro', 180.00, '2025-11-14 19:37:37'),
(207, 4, 3, 10694, 5, 'atualizar_status', 'concluido', 'pendente', '', 0.00, '2025-11-14 19:42:35'),
(208, 4, 3, 10694, 5, 'atualizar_status', 'pendente', 'concluido', 'pix', 180.00, '2025-11-14 19:42:38'),
(209, 4, 3, 10694, 5, 'atualizar_status', 'concluido', 'pendente', '', 0.00, '2025-11-14 19:45:53'),
(210, 4, 3, 10694, 5, 'atualizar_status', 'pendente', 'concluido', 'pix', 180.00, '2025-11-14 19:45:55'),
(211, 4, 3, 10694, 5, 'atualizar_status', 'concluido', 'pendente', '', 0.00, '2025-11-14 19:45:58'),
(212, 4, 3, 10694, 5, 'atualizar_status', 'pendente', 'em_andamento', '', 0.00, '2025-11-14 19:54:21'),
(213, 4, 3, 10694, 5, 'atualizar_status', 'em_andamento', 'concluido', 'pix', 180.00, '2025-11-14 19:54:25'),
(214, 4, 3, 10694, 5, 'atualizar_status', 'concluido', 'pendente', '', 0.00, '2025-11-14 19:54:27'),
(215, 4, 3, 10694, 5, 'atualizar_status', 'pendente', 'em_andamento', '', 0.00, '2025-11-14 19:59:07'),
(216, 4, 3, 10694, 5, 'atualizar_status', 'em_andamento', 'concluido', 'pix', 180.00, '2025-11-14 19:59:11'),
(217, 4, 3, 10694, 5, 'atualizar_status', 'concluido', 'pendente', '', 0.00, '2025-11-14 19:59:13'),
(218, 4, 3, 10694, 5, 'atualizar_status', 'pendente', 'orcamento', '', 0.00, '2025-11-14 19:59:15'),
(219, 4, 3, 10694, 5, 'atualizar_status', 'orcamento', 'aguardando_retirada', '', 0.00, '2025-11-14 19:59:18'),
(220, 4, 3, 10694, 5, 'atualizar_status', 'aguardando_retirada', 'pendente', '', 0.00, '2025-11-14 19:59:21'),
(221, 4, 3, 10694, 5, 'atualizar_status', 'pendente', 'orcamento', '', 0.00, '2025-11-14 19:59:37'),
(222, 4, 3, 10694, 5, 'atualizar_status', 'orcamento', 'pendente', '', 0.00, '2025-11-14 19:59:49'),
(223, 4, 3, 10701, 5, 'atualizar_status', 'pendente', 'concluido', 'dinheiro', 200.00, '2025-11-19 14:32:51'),
(224, 5, 4, 10696, 6, 'atualizar_status', 'em_andamento', 'concluido', 'dinheiro', 150.00, '2025-11-21 14:55:30'),
(225, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'pendente', '', 0.00, '2025-11-21 14:55:37'),
(226, 5, 4, 10696, 6, 'atualizar_status', 'pendente', 'concluido', 'dinheiro', 150.00, '2025-11-21 14:55:41'),
(227, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'dinheiro', 150.00, '2025-11-21 14:55:44'),
(228, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'dinheiro', 150.00, '2025-11-21 14:55:46'),
(229, 5, 4, 10696, 6, 'atualizar_status', 'concluido', 'concluido', 'dinheiro', 150.00, '2025-11-21 14:55:48'),
(230, 4, 3, 10702, 5, 'atualizar_status', 'pendente', 'em_andamento', '', 0.00, '2025-11-21 15:52:55'),
(231, 4, 3, 10703, 5, 'atualizar_status', 'pendente', 'concluido', 'pix', 250.00, '2025-11-21 17:56:01'),
(232, 4, 3, 10703, 5, 'atualizar_status', 'concluido', 'pendente', '', 0.00, '2025-11-21 18:06:55'),
(233, 4, 3, 10703, 5, 'atualizar_status', 'pendente', 'concluido', 'pix', 250.00, '2025-11-21 18:06:58'),
(234, 4, 3, 10703, 5, 'atualizar_status', 'concluido', 'em_andamento', '', 0.00, '2025-11-21 18:53:01'),
(235, 4, 3, 10703, 5, 'atualizar_status', 'em_andamento', 'pendente', '', 0.00, '2025-11-21 18:53:08'),
(236, 4, 3, 10703, 5, 'atualizar_status', 'pendente', 'em_andamento', '', 0.00, '2025-11-21 19:11:30'),
(237, 4, 3, 10700, 5, 'atualizar_status', 'pendente', 'em_andamento', '', 0.00, '2025-11-21 19:35:16');

-- --------------------------------------------------------

--
-- Estrutura para tabela `panic_padroes`
--

CREATE TABLE `panic_padroes` (
  `id` int(10) UNSIGNED NOT NULL,
  `chave` varchar(200) NOT NULL,
  `tipo_match` enum('substring','regex') NOT NULL DEFAULT 'substring',
  `componente` varchar(255) NOT NULL,
  `categoria` varchar(120) NOT NULL,
  `causa_provavel` text NOT NULL,
  `testes_sugeridos` text NOT NULL,
  `solucao_sugerida` text NOT NULL,
  `modelos_comuns` varchar(190) DEFAULT NULL,
  `escopo` enum('full','missing','panic','mask_hex') NOT NULL DEFAULT 'full'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `panic_padroes`
--

INSERT INTO `panic_padroes` (`id`, `chave`, `tipo_match`, `componente`, `categoria`, `causa_provavel`, `testes_sugeridos`, `solucao_sugerida`, `modelos_comuns`, `escopo`) VALUES
(1, 'agxg10p_bo_nmi', 'substring', 'AGXG10P_BO_NMI – identificação de board / GPU', 'Placa / GPU', 'Código comum em logs onde há suspeita de falha estrutural da placa ou identificação de board, muitas vezes ligado a área de CPU/GPU.', 'Inspecionar a lógica em microscópio, principalmente região de CPU/GPU e resistores de identificação de board; verificar histórico de queda forte, dobra ou oxidação.', 'Se reagir a calor/pressão ou houver dano visível, considerar reballing da CPU/GPU ou substituição da placa, dependendo da viabilidade para o cliente.', NULL, 'full'),
(2, 'agxk', 'substring', 'AGXK / AGXAccelerator – giroscópio/acelerômetro / GPU', 'Sensores inerciais / GPU', 'Em várias tabelas esse código é associado a problemas no acelerômetro/giroscópio ou na parte gráfica que conversa com eles.', 'Testar rotação, movimento e bússola; rodar apps que usam muito sensor de movimento; observar se o panic ocorre ao mexer o aparelho.', 'Trocar o conjunto de sensores (se for módulo dedicado) ou investigar região de GPU/CPU na placa em caso de reação a pressão/temperatura.', NULL, 'full'),
(3, 'amcc error', 'substring', 'AMCC ERROR – sensor de luz ambiente / ALS', 'Sensor de luz ambiente', 'Geralmente mapeado para falha no sensor de luz ambiente ou no flex que o contém.', 'Testar brilho automático; checar flex frontal e conector da tela; observar danos ou oxidação no front flex.', 'Substituir o flex frontal com ALS funcional; se não resolver, revisar trilhas do ALS e CI relacionado na placa.', NULL, 'full'),
(4, 'anc-postnand', 'substring', 'Anc-postnand – pós-acesso NAND / link glonasser', 'NAND / barramento', 'Relaciona-se a erros na fase pós-acesso da NAND, muitas vezes indicando problema de comunicação entre NAND, CPU e eventualmente GPS.', 'Testar restore completo em DFU; observar se trava sempre na mesma etapa; monitorar aquecimento em área da NAND.', 'Revisar trilhas de PCIe/barramento NAND, capacitores e, se necessário, reballing ou troca do chip NAND com clonagem de dados.', NULL, 'full'),
(5, 'ans recoverable panic', 'substring', 'ANS Recoverable Panic – erro recuperável de NAND', 'NAND', 'Indica que o sistema detectou falha em acesso à NAND, mas classifica como recuperável; costuma aparecer em aparelhos que reiniciam às vezes.', 'Checar histórico de travamentos, demora excessiva para abrir apps; rodar testes de estresse de leitura/gravação.', 'Se os sintomas forem recorrentes, tratar como início de falha de NAND: considerar reballing/troca, principalmente em aparelhos com muitos ciclos e uso intenso.', NULL, 'full'),
(6, '\\bans2\\b(?=[^\\n]{0,120}(nvme|nand|storage|ssd))', 'regex', 'ANS2 – controlador de NAND / falha mais severa', 'NAND', 'Versão mais “pesada” de erro de ANS, normalmente ligada a defeito mais crítico de NAND ou da placa ao redor.', 'Tentar restauração em DFU apenas para confirmar; se falhar repetidamente, focar na integridade física do chip e trilhas.', 'Reparo envolve serviço avançado em NAND (reball/troca) ou substituição de placa, com prioridade em backup de dados se possível.', NULL, 'full'),
(7, 'aop data abort', 'substring', 'AOP DATA ABORT – falha de acesso core AOP', 'AOP / CPU', 'Associado a falhas de acesso do processador de gerenciamento (AOP) a barramentos de dados, o que pode indicar problema em CPU, NAND ou barramentos críticos.', 'Verificar histórico de reflow em CPU, dano mecânico ou líquido na região; analisar se o panic é intermitente com calor/frio.', 'Em muitos casos exige trabalho avançado em CPU/NAND; na prática normalmente se avalia custo x benefício e se tenta focar em salvamento de dados.', NULL, 'full'),
(8, 'aop data\\link cmd timeout:bus 0', 'substring', 'AOP Data/Link CMD timeout – barramento de dados travado', 'AOP / barramento', 'Timeout de comando em barramento ligado ao AOP indica que um dos dispositivos no bus (memória, câmera, sensores) não está respondendo.', 'Testar desconectar câmeras, front flex e outros periféricos associados, ligando a placa com o mínimo possível; ver se o panic muda.', 'Identificar qual periférico derruba o bus e substituir; se acontecer mesmo sem periféricos, suspeitar de trilha ou CI na placa.', NULL, 'full'),
(9, 'aop nmi power', 'substring', 'AOP NMI POWER – falha de energização controlada pelo AOP', 'Power / AOP', 'Aponta para problema na sequência de energização comandada pelo AOP, muitas vezes ligada a flex de power, cabos ou falhas em linhas de alimentação.', 'Verificar flex de power, botões, conectores e sinais de oxidação; testar placa fora da carcaça para eliminar curto mecânico.', 'Substituir flex de power/flash ou componentes danificados e revisar trilhas de alimentação envolvidas na sequência de start.', NULL, 'full'),
(10, 'aop panic ', 'substring', 'AOP PANIC – falha genérica de AOP / vibra / áudio', 'AOP / vibração / áudio', 'Guia de erro geralmente associa AOP PANIC a problemas no circuito de vibração, grande áudio ou periféricos ligados ao AOP.', 'Testar vibração, alto-falante principal, campainha; desconectar vibra e áudio para ver se o panic persiste.', 'Reparar ou substituir vibra, big audio ou componentes no caminho do AOP conforme indicar o teste; se não resolver, investigar a lógica na área correspondente.', NULL, 'full'),
(11, 'aop panic - pressurecontroller', 'substring', 'AOP PANIC - PressureController – barômetro', 'Barômetro / dock', 'Esse padrão é diretamente relacionado ao sensor barométrico, muitas vezes no flex de dock ou system flex.', 'Verificar se o aparelho teve troca de dock / flex inferior; inspecionar área do barômetro e proximidades do conector.', 'Instalar flex/dock original ou de boa qualidade contendo barômetro funcional; se persistir, conferir trilhas do barômetro na placa.', NULL, 'full'),
(12, 'aop panic - scmto: 0 - prox', 'substring', 'AOP PANIC - SCMto:0 - prox – sensor de proximidade', 'Proximidade / front flex', 'Ligado a falha do sensor de proximidade: muito comum após troca de tela com flex frontal danificado ou paralelo.', 'Testar chamadas cobrindo a parte superior da tela; trocar o flex frontal (câmera/prox) por um original conhecido bom.', 'Substituir o front flex defeituoso e conferir montagem da tela para garantir que o sensor “enxerga” corretamente através do vidro.', NULL, 'full'),
(13, 'aop panic cs35l254', 'substring', 'AOP PANIC CS35L254 – driver de vibra / áudio (ARC)', 'Áudio / vibra', 'Esse identificador costuma apontar para o driver responsável por vibração ou parte do circuito de áudio (ARC driver).', 'Testar vibração, toques e alto-falante principal; verificar perímetro do CI indicado por curto ou aquecimento.', 'Substituir o CI driver e checar capacitores/indutores da malha; garantir se não há curto na vibra ou speaker.', NULL, 'full'),
(14, 'aop panic i2c timeout', 'substring', 'AOP PANIC I2C Timeout/Nrtkit – barramento I2C travado', 'Barramento / I2C', 'Timeout em I2C no contexto do AOP indica que algum flex ou periférico travou a linha de comunicação.', 'Ligar a placa desconectando flex de tela, front flex, dock, etc., reconectando um por vez e observando em qual volta o panic.', 'Trocar o cabo/flex que causa a falha; se o problema persistir mesmo com tudo desconectado, revisar trilhas I2C e componentes intermediários.', NULL, 'full'),
(15, 'aop panic prox(6)', 'substring', 'AOP PANIC PROX(6) – proximidade', 'Proximidade', 'Outro formato de erro de sensor de proximidade, com contagem interna (6).', 'Mesmo raciocínio: testar sensor de proximidade via chamadas; usar outro front flex de teste.', 'Trocar front flex / módulo de proximidade; revisar conector e área física onde o sensor lê através da tela.', NULL, 'full'),
(16, 'apcie (0.s3e)', 'substring', 'APCIE (0.S3E) – comunicação PCIe/NAND', 'NAND / PCIe', 'Esse texto aponta erro fatal de comunicação da interface PCIe com a NAND.', 'Testar restauração completa; acompanhar se travamentos acontecem ao ler/gravar grandes quantidades de dados.', 'Revisar trilhas PCIe, capacitores e, se necessário, reballing ou troca da NAND.', NULL, 'full'),
(17, 'apcie (wlan)', 'substring', 'APCIE (wlan) – interface PCIe do Wi-Fi', 'Wi-Fi / PCIe', 'Indica que o problema está na linha PCIe ligada ao módulo Wi-Fi/Bluetooth.', 'Ver se o Wi-Fi fica cinza ou não liga; testar em várias redes; medir tensões de alimentação do módulo.', 'Fazer reballing ou troca do módulo Wi-Fi/BT e checar trilhas da linha PCIe.', NULL, 'full'),
(18, 'apcie (bt)', 'substring', 'APCIE (bt) – interface PCIe do Bluetooth', 'Bluetooth / PCIe', 'Similar ao caso de wlan, mas com foco em Bluetooth; pode vir junto com problemas de Wi-Fi.', 'Testar emparelhamento de fones/caixas BT; verificar se Wi-Fi também apresenta falhas.', 'Reparar o mesmo módulo combo Wi-Fi/BT ou trilhas associadas conforme diagnóstico.', NULL, 'full'),
(19, 'apple tristar2: could not find system id', 'substring', 'Apple Tristar2 – CI de USB/carga / identificação de sistema', 'Carga / USB', 'Mensagem clássica para falha de Tristar/Hydra/Tristar2 ou dock de carga, quando o sistema não consegue identificar corretamente a interface.', 'Testar com cabos e carregadores diferentes; verificar se o computador reconhece o iPhone; medir tensões USB e olhar por oxidação na área de dock.', 'Substituir Tristar/Hydra e, se necessário, o flex de dock; revisar resistores de identificação e trilhas da porta lightning.', NULL, 'full'),
(20, 'applesmartio', 'substring', 'AppleSmartIO – controlador inteligente de I/O / firmware', 'I/O / firmware', 'Erro de “firmware fatal prefetch abort” ligado ao SmartIO indica problema na lógica de I/O ou em memória/firmware.', 'Testar restauração do iOS em DFU; verificar se o problema é reproduzido em software limpo; inspecionar região de I/O e dock.', 'Se o erro persistir após restore limpo, suspeitar de falha em CI de I/O ou trilhas; considerar substituição do CI ou placa conforme custo.', NULL, 'full'),
(21, 'apple ppm', 'substring', 'Apple PPM – gerenciamento de energia / Lightning / Tristar / Tigris', 'Power / carga', 'Vários materiais relacionam Apple PPM com falhas em energia de carga, envolvendo dock, Tristar, Tigris e resistores de pull-up dessa malha.', 'Testar corrente de carga, cabo, carregador; medir tensões na linha principal de carga e no CI de charge.', 'Substituir flex de dock e, se necessário, Tristar/Tigris; revisar indutores, capacitores e resistores nas linhas de carga.', NULL, 'full'),
(22, 'attemping to forcibly halt', 'substring', 'Attempting to forcibly halt CPU – tentativa de parada forçada da CPU', 'CPU / SDRAM', 'Associado a erros críticos de execução da CPU, muitas vezes ligados a alimentação deficiente, SDRAM com problema ou BGA da CPU.', 'Monitorar consumo em fonte; testar reação a leve flexão ou calor na região da CPU; observar se há histórico de queda forte.', 'Se reagir a pressão/temperatura, forte suspeita de solda fria na CPU/SDRAM: reballing ou troca de placa são as soluções realistas.', NULL, 'full'),
(23, 'bad tailq elm', 'substring', 'Bad tailq elm – cristal principal / clock 24 MHz', 'Cristal / clock', 'Documentos de referência ligam esse código a falha no cristal oscilador principal de 24 MHz ou em seus componentes de suporte.', 'Verificar se o aparelho reinicia com qualquer movimento e se há histórico de parafuso longo (“screw damage”) perto da área do cristal.', 'Reparar trocando o cristal e capacitores relacionados; em caso de screw damage severo, pode exigir jumpers entre camadas ou troca de placa.', NULL, 'full'),
(24, 'baseband radio consequence failed', 'substring', 'Baseband Radio Consequence Failed – CPU de RF/baseband', 'Baseband / RF', 'Indica falha séria no processador de baseband ou nas suas alimentações, podendo afetar também Wi-Fi/Bluetooth em alguns modelos.', 'Checar IMEI, sinal de rede, chamadas e dados; medir tensões do PMIC do baseband e procurar indutores/capacitores em curto.', 'Reparo avançado em baseband (reball/troca do chipset e revisão do PMIC); muitas vezes o caminho comercial é substituição de placa com foco em salvar dados.', NULL, 'full'),
(25, 'checkbusstatus scl is stuck low', 'substring', 'CheckBusStatus SCL is stuck low – barramento I2C travado em nível baixo', 'I2C / botão Home', 'Padrão associado a barramento I2C com SCL preso em nível baixo, frequentemente por curto em flex do botão Home ou no FPC correspondente.', 'Testar sem o flex do Home conectado; medir resistência entre SCL e GND; inspecionar o conector e o cabo por dano físico.', 'Substituir o flex do botão Home ou reparar curto no FPC; se persistir, investigar resistores de pull-up e trilhas na placa.', NULL, 'full'),
(26, 'cp_com_norm request', 'substring', 'CP_COM_NORM REQUEST – comunicação CPU ↔ NAND/câmera', 'CPU / NAND / câmera', 'Esse código aparece em tabelas como pedido de comunicação entre CPU, memória NAND e câmera, apontando falha em um desses pontos.', 'Testar o aparelho sem câmeras conectadas e observar se o panic muda; rodar restauração em DFU para verificar comportamento de leitura/gravação.', 'Se a falha sumir sem a câmera, trocar módulo; se persistir, focar em trilhas da NAND e, em último caso, reballing/troca de NAND.', NULL, 'full'),
(27, 'dart-disp0', 'substring', 'Dart-disp0 SMMU error – câmera traseira / LDO de câmera', 'Câmera traseira / LDO', 'Ligado a falha no mapeamento de memória (SMMU) da câmera principal, muitas vezes causado por módulo em curto ou LDO de câmera com problema.', 'Testar o iPhone sem a câmera traseira e depois com outra de teste; medir tensões do LDO de câmera.', 'Trocar a câmera traseira e/ou o regulador LDO defeituoso; revisar capacitores próximos à alimentação da câmera.', NULL, 'full'),
(28, 'device audio-speaker-top', 'substring', 'Device audio-speaker-top – flex do alto-falante de ouvido', 'Áudio / front flex', 'Esse texto aparece em panics ligados ao alto-falante superior/earpiece, geralmente apontando problema no flex frontal que leva o speaker e sensores. ', 'Testar chamadas em viva-voz e no ouvido; abrir o aparelho e inspecionar o flex da câmera frontal/earpiece; testar com flex frontal de reposição.', 'Substituir o flex da câmera frontal + speaker de ouvido; se o erro persistir, revisar o circuito de áudio correspondente na placa.', NULL, 'full'),
(29, 'ememory, pcie', 'substring', 'EMEMORY, PCIe – memória e barramento PCIe', 'NAND / PCIe', 'Relatado como erro de memória e barramento PCIe, sugerindo problema de NAND ou dos capacitores/trilhas dessa linha.', 'Testar restauração; monitorar aquecimento em área de NAND; medir se há curto nas linhas de alta velocidade e capacitores de PCIe.', 'Substituir a NAND se confirmado defeito interno e trocar/realinhar capacitores da linha PCIe; em danos graves, pode requerer troca de placa.', NULL, 'full'),
(30, 'firmware fatal', 'substring', 'FIRMWARE FATAL – erro crítico de firmware (iOS/NAND)', 'Firmware / NAND', 'Tabela de erros associa esse texto a falhas graves de firmware, normalmente relacionadas à NAND ou corrupção de sistema.', 'Tentar restauração em DFU; se não concluir, analisar logs de instalação para ver se trava em escrita/leitura de disco.', 'Quando persistente, tratar como defeito de NAND ou trilhas: reballing/troca; se só ocorreu após update, tentar restaurar diferentes versões de iOS antes de partir para hardware.', NULL, 'full'),
(31, 'fed err', 'substring', 'FED ERR (PARITY COUNTER OVERFLOW/MULTI HIT) – erro de paginação', 'SDRAM / NAND', 'Erro de contagem/paridade excessiva, ligado a problemas em SDRAM ou em como a NAND entrega os dados.', 'Observar se os travamentos aparecem sob carga pesada (jogos, vídeo 4K); testar em DFU; verificar se há aquecimento anormal na área de RAM/NAND.', 'Reparo avançado em RAM ou NAND conforme diagnóstico; na prática, muitas vezes a solução viável é substituição de placa com recuperação de dados.', NULL, 'full'),
(32, 'gfx gpu', 'substring', 'GFX GPU – processador gráfico / CPU *especialmente iPhone 8*', 'GPU / CPU', 'Guias citam esse código em iPhone 8 como falha de GPU/CPU, muitas vezes ligada a problema de camada de placa ou BGA. ', 'Testar aquecimento sob uso gráfico intenso; observar se o panic ocorre com jogos ou vídeo; testar reação à leve pressão na board.', 'Em caso de reação mecânica/térmica, considerar reballing de CPU/GPU; para uso comercial, normalmente se troca a placa e prioriza backup.', NULL, 'full'),
(33, 'h3k5 tglon', 'substring', 'H3K5 Tglon – codec/amplificadores de áudio', 'Áudio', 'Referenciado em várias listas como código ligado ao codec de áudio ou amplificadores, frequentemente após dano líquido ou uso de fone/cabo problemático. ', 'Testar chamadas, viva-voz, gravação de voz e toques; verificar aquecimento na área do codec; medir se há curto nas linhas de saída para alto-falantes.', 'Reparar substituindo CI de áudio/amplificadores e revisando capacitores/indutores da malha; conferir se speakers não estão em curto antes de entregar.', NULL, 'full'),
(34, 'i2c0 (cpu', 'substring', 'I2C0 – barramento I2C principal (dependendo da geração de CPU)', 'Barramento I2C', 'Códigos I2C0 associados a A8/A9/A10/A11/A12 normalmente significam que o barramento I2C principal (ligando vários CIs) está travado ou com falha em algum dispositivo.', 'Consultar o esquema para ver quais CIs estão na linha I2C0 naquele modelo; desconectar flex de dock, display, home, etc., até o barramento se liberar.', 'Substituir o flex ou CI que derruba a linha; revisar resistores de pull-up e trilhas; em casos extremos pode ser defeito interno de CPU.', NULL, 'full'),
(35, 'i2c1 (cpu', 'substring', 'I2C1 – segundo barramento I2C (home, carga, etc.)', 'Barramento I2C', 'Mensagens com I2C1 para várias gerações de CPU indicam problema na segunda linha de I2C, geralmente ligada a flex de carga e botão Home.', 'Desconectar dock e flex do botão Home, testar se o panic desaparece; medir resistência de SDA/SCL para GND.', 'Trocar dock e/ou flex do Home; se persistir com tudo desconectado, revisar trilhas do board e CI envolvidos no barramento.', NULL, 'full'),
(36, 'i2c2 ', 'substring', 'I2C2 – barramento de câmera frontal/display', 'Barramento I2C / câmera/display', 'I2C2 costuma estar ligado a front flex (câmera frontal, sensor, às vezes display) dependendo do modelo.', 'Testar o aparelho sem front flex e depois com um de teste; em alguns modelos, testar telas diferentes para ver se o erro muda.', 'Substituir o flex/câmera/display que esteja travando o barramento; se mesmo com peças boas o erro continuar, revisar a lógica no setor correspondente.', NULL, 'full'),
(37, 'mic-temp-sens1', 'substring', 'Mic-temp-sens1 – micro/sensor térmico no conjunto frontal (próx. ao fone de ouvido)', 'Sensor / front flex', 'Aparece em panics de iPhone 7/8/X/11 após troca de tela, indicando problema no sensor “mic-temp-sens1”, geralmente no flex frontal (câmera frontal + sensor + fone de ouvido).', 'Testar o aparelho com outro front flex completo (câmera frontal + sensor + speaker de ouvido) conhecido bom; inspecionar o conector da tela na placa, procurar pinos tortos/oxidados; conferir se o flex não foi esmagado na montagem.', 'Substituir o front flex completo se o erro sumir com peça de teste; se persistir mesmo com flex novo, revisar trilhas i2c associadas a mic-temp-sens1 e componentes na região do conector da tela.', NULL, 'full'),
(38, 'mic-temp-sens2', 'substring', 'Mic-temp-sens2 – microfone/sensor próximo ao flash / power (muito comum em iPhone 11)', 'Sensor / power flex / dock', 'Tabelas de panic e device-tree associam mic-temp-sens2 ao microfone/sensor térmico perto do flash ou ao flex inferior, muito visto em iPhone 11 e 11 Pro com reboot a cada 3 min e “Missing sensor(s): mic-temp-sens2”.', 'Verificar histórico de troca de tela, power flex ou dock; testar primeiro com flex de power/flash de boa qualidade; se não resolver, testar também com flex/dock novo; checar se há dano líquido ou trilhas arrancadas na região.', 'Substituir o flex que estiver com falha (power/flash ou dock) até o código parar de aparecer; se mesmo com peças boas persistir, seguir trilha do mic-temp-sens2 na placa e revisar componentes em série com o sensor.', NULL, 'full'),
(39, 'lcc bus error', 'substring', 'LCC BUS ERROR – barramento de áudio/baseband (I2S)', 'Áudio / baseband / barramento', 'Telecélula e outras tabelas citam LCC BUS ERROR como falha no barramento de áudio/baseband, geralmente usando I2S entre codec de áudio e baseband.', 'Testar chamadas de voz, viva-voz e gravações; observar se o aparelho perde sinal ou trava ao fazer/receber ligações; inspecionar a área do codec de áudio e baseband sob microscópio em busca de oxidação ou ressolda.', 'Reparar substituindo codec de áudio e/ou revisar trilhas de I2S entre áudio e baseband; em casos com dano líquido grave na área de RF, pode ser mais viável trocar a placa preservando dados do cliente.', NULL, 'full'),
(40, 'lsu master clock', 'substring', 'LSU Master clock – cristal oscilador principal (relacionado a Wi-Fi/Bluetooth e clock do sistema)', 'Cristal / clock / Wi-Fi', 'Guias de panic listam LSU como “master clock crystal”, ligado ao cristal principal que serve Wi-Fi/Bluetooth e outras partes do sistema.', 'Verificar se o aparelho reinicia com toques leves na carcaça, se há histórico de “screw damage” próximo ao cristal; testar Wi-Fi e Bluetooth (cinza, alcance baixo etc.).', 'Inspecionar e, se necessário, substituir o cristal oscilador e capacitores de desacoplamento; se houver trilhas rompidas por parafuso longo, pode ser necessário fazer jumpers ou, em casos extremos, trocar a placa.', NULL, 'full'),
(41, 'prew-next', 'substring', 'PREW-NEXT – código vinculado a cristal oscilador', 'Cristal / clock', 'Em tabelas de assistência aparece como código de falha de cristal (PREW-NEXT), indicando problema de oscilador ou suas malhas de desacoplamento.', 'Checar região do cristal no board, possível dano mecânico (trincas, componentes faltando), medir se há oscilação com osciloscópio quando disponível.', 'Trocar o cristal e capacitores associados; se houver dano estrutural por screw damage, avaliar se vale o trabalho de reconstruir trilhas ou se é melhor trocar a placa.', NULL, 'full'),
(42, ' codec ', 'substring', 'CODEC – CI principal de áudio (codec de som)', 'Áudio', 'Em várias listas, o código “CODEC” está ligado diretamente ao CI de áudio (codec): falhas em voz, toque, gravação e reinícios durante uso de áudio.', 'Testar chamadas (microfone / alto-falante superior / viva-voz), gravação de vídeo e notificação sonora; observar aquecimento na área do CI de áudio e examinar se houve dano líquido.', 'Substituir o codec de áudio (CI grande de áudio) e revisar capacitores/indutores da linha; testar também alto-falantes para garantir que não há curto forçando a saída do CI novo.', NULL, 'full'),
(43, 'pcie----s3e us.exfix', 'substring', 'PCIE----S3E US.EXFIX – falha severa no barramento PCIe (NAND ⟷ CPU)', 'NAND / PCIe', 'Telecélula relaciona PCIE----S3E US.EXFIX a falha do barramento PCIe entre CPU e NAND, normalmente com necessidade de inspeção da lógica e possível troca de NAND.', 'Tentar restauração em DFU e ver se o log volta com o mesmo código; observar se o aparelho reinicia sempre em momentos de leitura/gravação intensos (backup, instalação de apps).', 'Revisar capacitores da linha PCIe, trilhas entre CPU e NAND; se confirmado defeito em NAND, fazer reballing ou substituição com clonagem de dados, de acordo com o que for viável para o cliente.', NULL, 'full'),
(44, 'dcp panic', 'substring', 'DCP PANIC – co-processador de display (DCP) / pipeline de vídeo', 'Display / co-processador', 'Em iPhones mais novos (12/13/14), DCP PANIC costuma estar ligado ao co-processador de display (DCP) ou à comunicação com ele, gerando reinícios aleatórios com tela travando ou apagando.', 'Verificar histórico de troca de tela e bateria; testar outra tela de boa procedência; checar conectores e região de PMU de display em busca de ressolda ou oxidação.', 'Se sumir com tela de teste, manter tela nova; se persistir, investigar região do DCP/PMU de display e linhas de alimentação associadas, podendo exigir reparo avançado em placa.', NULL, 'full'),
(45, 'smc panic assertion', 'substring', 'SMC PANIC ASSERTION – falha em assert de energia (muitas vezes ligado a GPU/upper board)', 'SMC / GPU / power', 'Guias recentes de panic para iPhone 13+ citam SMC PANIC ASSERTION como falha de assert de energia, frequentemente associada a GPU ou alimentação da CPU na parte superior da placa.', 'Monitorar consumo em fonte, aquecimento de bobinas de CPU/GPU e PMIC; verificar se o aparelho reinicia sob carga pesada (jogos, vídeo 4K, câmera).', 'Revisar bobinas e capacitores de alimentação da CPU/GPU; se houver alteração com calor/pressão, considerar problema de BGA em CPU/GPU e avaliar reballing ou troca de board.', NULL, 'full'),
(46, 'smc assertion type panic', 'substring', 'SMC assertion type panic – variação de erro de assert do SMC', 'SMC / power', 'Forma alternativa da mesma família de erros do SMC, indicando que a controladora de sistema detectou condição inválida em energia/temperatura.', 'Checar se o log cita também GPU, CPU ou bateria ao redor desta linha; monitorar consumo e temperatura com e sem carga; avaliar histórico de danos em PMIC.', 'Aplicar a mesma linha de raciocínio de SMC PANIC ASSERTION: revisar malhas de energia e, em casos de suspeita de solda fria em BGA, considerar reball ou substituição da placa.', NULL, 'full'),
(47, 'kernel instructglon fetch abort', 'substring', 'Kernel instructglon fetch abort – terminação de instrução da CPU (às vezes ligado a CI de carga rápida)', 'CPU / power', 'Listas de panic citam esse código como “kernel instruction terminated”, indicando falha crítica na execução da CPU, muitas vezes relacionada a comunicação com CI de carga rápida ou defeito interno da CPU.', 'Verificar se há histórico de superaquecimento forte, danos próximos a PMIC ou ICs de carga rápida; monitorar consumo em fonte durante o boot até o panic.', 'Se houver indícios de falha em CI de carga rápida, substituí-lo e retestar; se a falha parecer diretamente ligada à CPU (reage a calor/pressão na CPU), tratar como problema de BGA/CPU com reparo avançado ou troca de placa.', NULL, 'full'),
(48, 'panic cpu x caller', 'substring', 'panic(cpu x caller ...) – panic genérico da CPU (frequente em 12 mini e similares)', 'CPU / placa', 'Muito visto em logs de iPhone 12 mini após troca de tela/bateria, indicando crash da CPU iniciado em determinado caller (função), podendo ter origem em tela, bateria ou na própria placa.', 'Testar com tela original/boa e bateria original; observar se o problema muda ao desconectar periféricos (câmeras, dock, sensores).', 'Se com tela e bateria boas o panic continuar igual, focar na placa: verificar danos em região de PMIC/CPU; em muitos casos de 12 mini com queda forte, o reparo realista é troca de placa com salvamento de dados.', NULL, 'full'),
(49, 'device audio-convoy', 'substring', 'device audio-convoy – dispositivo de áudio ligado ao conjunto frontal (earpiece / flex frontal)', 'Áudio / front flex', 'Log de panic da Apple cita “for device audio-convoy” em erros de I2C, associado a comunicação de áudio com o conjunto frontal (earpiece, possivelmente via front flex).', 'Testar chamadas no ouvido e em viva-voz; abrir o aparelho e inspecionar front flex e conector de tela; testar com front flex de substituição.', 'Substituir o front flex (câmera frontal + earpiece) ou speaker de ouvido se identificado defeito; se o log continuar apontando audio-convoy mesmo com partes novas, revisar o circuito de áudio ligado ao earpiece na placa.', NULL, 'full'),
(50, 'no pulse on', 'substring', 'NO PULSE ON – falha em linha de pulso para alto-falante / flex power', 'Áudio / power', 'Em tabelas de erro aparece “NO PULSE ON Alto falante, flex power”, sugerindo ausência de pulso de drive em alto-falante ligado ao flex de power, possivelmente por falha em PM/1V8 Always.', 'Testar alto-falantes (inferior e superior), trocar por peças de teste; inspecionar flex de power e região de PMU/1V8 Always em busca de curto em capacitores.', 'Substituir flex/alto-falante que estiver puxando a linha; se não houver curto nos periféricos, investigar CI de áudio ou PMU responsável por gerar esse pulso e substituir conforme necessidade.', NULL, 'full'),
(51, 'sd: 0 missing sensor(s): tg0b', 'substring', 'SD: 0 Missing sensor(s): TG0B – sensor de temperatura da bateria não detectado', 'Bateria / carga', 'Alguns logs novos de iPhone 13/14 mostram “SD: 0 Missing sensor(s): TG0B”, reforçando que o sistema não está vendo o sensor térmico da bateria (muitas vezes ligado a TIGRIS/linha de bateria).', 'Testar outra bateria original ou de excelente procedência; inspecionar conector de bateria e região de TIGRIS/PMU por oxidação, ressolda ou componentes quebrados.', 'Se com bateria nova o código desaparecer, manter a bateria; se continuar, revisar malha do sensor de temperatura (linha NTC) e, se necessário, substituir CI de carga (TIGRIS ou equivalente) e componentes próximos.', NULL, 'full'),
(52, 'tg1b', 'substring', 'TG1B – segundo sensor térmico ligado à bateria/pacote em aparelhos mais novos', 'Sensor térmico / bateria', 'Em alguns modelos como iPhone XS/XS Max e posteriores, o log mostra TG1B junto com TG0B como sensores de temperatura da bateria/pacote, indicando falha de leitura em um canal adicional.', 'Verificar se aparece “Missing sensor(s): TG0B TG1B”; testar com outra bateria; inspecionar conector e trilhas de sensor de temperatura na placa.', 'Substituir a bateria; se o código persistir com bateria boa, seguir trilha do segundo sensor térmico (TG1B) e revisar resistores/CI relacionados na lógica.', NULL, 'full'),
(53, 'mic2', 'substring', 'Mic2 – microfone/sensor térmico ligado ao flex (comum em iPhone 11)', 'Sensor / flex lateral', 'Missing sensor(s): mic2 indica que o sistema não está enxergando o sensor Mic2, geralmente ligado ao flex lateral (power/flash ou conjunto de micro/sensor na lateral). Muito comum em iPhone 11 após troca de tela, carcaça ou impacto na lateral.', '• Ver histórico de troca de tela, carcaça e flex de power/flash;\n• Testar com flex lateral (power/flash/micro) de boa qualidade;\n• Inspecionar o conector correspondente na placa por pinos tortos/oxidados;\n• Ver se o flex não foi prensado ou mordido pela carcaça/parafusos.', 'Se o panic some com flex de teste, substituir o flex defeituoso.\nSe o erro persistir mesmo com flex novo e original, seguir trilhas do Mic2 na placa, conferir resistores/filtros em série e, em último caso, avaliar dano estrutural na lógica da região.', NULL, 'full'),
(54, 'mic1', 'substring', 'Mic1 – microfone / sensor ligado ao flex de carga (dock)', 'Sensor / Áudio / Dock', 'Missing sensor(s): mic1 indica que o sistema não está enxergando o sensor Mic1, geralmente ligado ao flex de carga. Muito comum após troca de dock, troca de conector de carga ou oxidação na parte inferior da placa.', '• Ver histórico de trocas de dock / conector de carga;\n• Testar com flex de carga original ou de excelente qualidade;\n• Inspecionar o conector do dock na placa em microscópio (pinos tortos, oxidação, trilha arrancada);\n• Conferir se não há resina, fluxo ou sujeira entre os pinos.', 'Substituir o flex de carga se o panic desaparecer com peça de teste. Se mesmo com dock bom o erro permanecer, seguir trilhas de Mic1 na placa, verificar resistores/filtros em série e, em último caso, avaliar possível dano estrutural na região inferior da placa.', 'iPhone 6s–12 / SE 2020 / X / XR / XS / 11 / 12', 'missing'),
(55, 'prs0', 'substring', 'PRS0 – sensor barométrico ligado ao flex de carga', 'Sensor / Pressão / Dock', 'Missing sensor(s): prs0 aponta que o barômetro (sensor de pressão) não está sendo detectado. Na maioria dos modelos antigos, esse sensor fica no flex de carga, então qualquer troca de dock paralelo ou dano nesse flex pode gerar o panic.', '• Testar com flex de carga original ou de qualidade comprovada;\n• Verificar se o aparelho passou por troca de conector de carga, queda em água ou oxidação na região do dock;\n• Inspecionar o componente barômetro no flex (quando visível) e o conector correspondente na placa.', 'Trocar o flex de carga por uma peça confiável. Se o problema persistir, rastrear as linhas de comunicação do PRS0 na placa (I2C / alimentação) e verificar por trilhas rompidas, componentes em curto ou oxidação.', 'iPhone 6s–12 / SE 2020 / X / XR / XS / 11 / 12', 'missing'),
(56, 'TG0B', 'substring', 'TG0B – sensor de temperatura / monitoramento de bateria', 'Bateria / Temperatura', 'Missing sensor(s): TG0B indica que o sistema não consegue ler o sensor de temperatura associado à bateria (gas gauge). Muito comum com baterias paralelas de baixa qualidade ou conector de bateria danificado.', '• Verificar se a bateria é original ou paralela;\n• Testar com bateria original ou de excelente procedência;\n• Inspecionar o conector da bateria na placa (pinos amassados, oxidados, trilhas arrancadas);\n• Conferir solda e continuação das linhas de dados/temperatura da bateria.', 'Trocar a bateria por uma peça confiável. Caso o código persista mesmo com bateria original, seguir trilhas da linha TG0B na placa, checar gas gauge e componentes associados, podendo ser necessário reball/troca do CI envolvido.', 'iPhone 8–12 / X / XR / XS / 11 / SE 2020', 'missing'),
(57, 'TG1B', 'substring', 'TG1B – sensor térmico secundário (bateria / power)', 'Bateria / Temperatura', 'Missing sensor(s): TG1B indica ausência de leitura de um segundo sensor de temperatura associado à área de bateria/power. Costuma aparecer junto com códigos relacionados à bateria, flex ou gas gauge.', '• Testar com outra bateria de boa procedência;\n• Verificar histórico de troca de bateria, impacto próximo ao conector e reparos em power;\n• Inspecionar componentes de monitoramento de temperatura na região de power/bateria.', 'Substituir bateria e revalidar. Se não resolver, investigar trilhas da linha TG1B na placa, conferindo resistores/filtros em série e, se necessário, avaliar possível dano em CI de gerenciamento de energia (PMIC/gas gauge).', 'iPhone 8–12 / X / XR / XS / 11 / SE 2020', 'missing'),
(58, 'TG0V', 'substring', 'TG0V – sensor / linha de monitoramento da bateria', 'Bateria / Power', 'Missing sensor(s): TG0V geralmente está ligado a monitoramento avançado de bateria/gas gauge. Falhas nessa linha surgem com baterias não originais, danos no conector ou problema em CI de gerenciamento.', '• Checar se o aparelho usa bateria paralela ou remanufaturada;\n• Testar com bateria original conhecida;\n• Analisar conector da bateria e região de power (indutores, coils e filtros próximos).', 'Começar por troca de bateria. Se o panic continuar, partir para diagnóstico de power, verificando integridade do gas gauge e PMIC, podendo exigir reball ou substituição desses CIs.', 'iPhone 8–12 / X / XR / XS / 11', 'missing'),
(59, 'TB0V', 'substring', 'TB0V – linha de bateria / monitoramento', 'Bateria / Power', 'Missing sensor(s): TB0V indica falha em outra linha ligada à bateria/monitoramento. Pode aparecer combinado com TG0B/TG1B, reforçando suspeita de bateria paralela ou dano em power.', '• Testar com outra bateria de confiança;\n• Verificar histórico de trocas e reparos na região de power;\n• Analisar a integridade de trilhas e componentes próximos ao conector de bateria.', 'Se trocar a bateria não resolver, seguir o caminho da linha TB0V na placa, verificar componentes em série e possíveis danos em CIs de gerenciamento. Em muitos casos, o reparo é de nível avançado (microsoldagem).', 'iPhone 8–12 / X / XR / XS / 11', 'missing'),
(60, 'AOP PANIC', 'substring', 'AOP PANIC – SCMto: 0 – prox (sensor de proximidade / ALS)', 'Tela / Proximidade', 'Mensagens como \"AOP PANIC – SCMto: 0 – prox\" indicam que o sistema perdeu comunicação com o conjunto de sensores frontais (proximidade, ALS) ligados ao flex da tela. Ocorre com frequência após trocas de tela, flex frontal danificado ou peças paralelas de baixa qualidade.', '• Verificar histórico de troca de tela;\n• Testar com tela completa original ou de qualidade comprovada;\n• Inspecionar flex frontal (sensor de proximidade/ALS) e conector correspondente na placa;\n• Observar sinais de líquido ou oxidação na parte superior do aparelho.', 'Trocar a tela (com flex frontal integrado) por uma peça confiável. Se o panic sumir, descarta-se problema de placa. Se persistir mesmo com tela boa, investigar trilhas do circuito AOP e região de controle de sensores frontais na placa.', 'iPhone X–12 / XR / XS / 11 / 12', 'panic'),
(61, 'kernel data abort', 'substring', 'Kernel data abort – possível falha estrutural em CPU / memória', 'CPU / Estrutural', 'Mensagens contendo \"kernel data abort\" normalmente indicam que o kernel tentou acessar dados em endereço inválido ou corrompido. Na prática de bancada, isso está frequentemente associado a problemas de CPU, trilhas principais de alimentação ou separação de camadas na placa (efeito de aquecimento, empeno ou reflow mal executado).', '• Verificar histórico de reparos anteriores em CPU ou rebale de placa;\n• Analisar o aparelho para sinais de empeno, oxidação severa ou danos mecânicos intensos;\n• Monitorar consumo em fonte de bancada durante o boot para ver se há comportamento irregular típico de falha de CPU.', 'Em muitos casos, o reparo é de alto risco: reball da CPU, reball de camadas da placa ou substituição da placa completa. Antes disso, descartar causas mais simples (curtos em linhas principais, CIs de alimentação em curto) para não executar um serviço desnecessariamente invasivo.', 'iPhone 7–12 / X / XR / XS / 11 / 12', 'panic'),
(62, '0x800', 'substring', '0x800 – possível falha em flex da porta de carga', 'Dock / Porta de carga', 'Máscaras contendo 0x800 em panics de iPhone 13 costumam estar associadas a falhas na porta de carga ou no flex correspondente. Pode ser peça paralela, dano na região da porta ou oxidação.', '• Ver histórico de troca de dock / porta de carga;\n• Testar com flex de carga original ou de altíssima qualidade;\n• Inspecionar conector do dock na placa em microscópio;\n• Verificar se houve contato com líquido na região da porta de carga.', 'Substituir o flex da porta de carga por peça confiável. Se ainda assim o panic recorrer, verificar trilhas relacionadas ao dock na placa e possíveis danos em CIs de comunicação/USB associados.', 'iPhone 13 / 13 mini / 13 Pro / 13 Pro Max', 'mask_hex'),
(63, '0x1000', 'substring', '0x1000 – possível problema no flex frontal (proximidade / ALS)', 'Tela / Sensores frontais', 'A máscara 0x1000 em iPhone 13 frequentemente indica falha em sensores frontais, como proximidade/ALS, ligados ao flex da parte superior da tela. Muito comum após troca de tela ou uso de peças paralelas.', '• Verificar se a tela já foi trocada;\n• Testar com uma tela completa conhecida boa;\n• Inspecionar flex frontal e conector correspondente na placa;\n• Conferir se há marcas de líquido na área superior do aparelho.', 'Trocar a tela ou o conjunto de sensores frontais por peça confiável. Se o erro persistir mesmo com tela boa, partir para investigação de trilhas e componentes da linha de proximidade/ALS na placa.', 'iPhone 13 / 13 mini / 13 Pro / 13 Pro Max', 'mask_hex'),
(64, '0x1800', 'substring', '0x1800 – possível combinação de falhas em dock + sensores frontais', 'Dock / Tela / Sensores', 'A combinação 0x1800 (0x800 + 0x1000) sugere que o sistema está marcando falhas tanto em linhas da porta de carga quanto em sensores frontais. É comum em aparelhos com histórico de múltiplos reparos (troca de dock e tela).', '• Verificar histórico de troca de porta de carga e tela;\n• Testar com dock original e tela de teste conhecida boa;\n• Inspecionar visualmente toda a parte inferior (dock) e superior (sensores frontais) do aparelho.', 'Tratar como diagnóstico em duas frentes: primeiro validar dock com peça confiável, depois validar tela/sensores frontais. Se com ambos bons o panic continuar, investigar trilhas correspondentes no board e possíveis danos em CIs que atendem essas linhas.', 'iPhone 13 / 13 mini / 13 Pro / 13 Pro Max', 'mask_hex'),
(65, '0x400', 'substring', '0x400 – suspeita de separação de camadas / dano estrutural na placa', 'Estrutural / Placa', 'A máscara 0x400 em iPhone 13 tem sido associada por muitos técnicos a problemas de separação entre camadas da placa (board sandwich), soldas fracas ou dano estrutural. Pode aparecer após quedas fortes, empeno do aparelho ou reparos agressivos em placa.', '• Verificar histórico de queda severa, calor excessivo ou reflow/reball anterior;\n• Inspecionar a placa quanto a empeno e trincas nas camadas;\n• Monitorar comportamento de consumo em fonte ao tentar ligar;\n• Verificar se há outros códigos combinados (como 0x800/0x1000) que apontem para áreas específicas.', 'Na maioria dos casos, o reparo é de alto risco, envolvendo retrabalho nas camadas da placa (reball, reflow controlado, underfill, etc.) ou substituição completa do board. Recomenda-se priorizar backup de dados sempre que possível antes de qualquer tentativa agressiva de reparo.', 'iPhone 13 / 13 mini / 13 Pro / 13 Pro Max', 'mask_hex'),
(66, 'mic3', 'substring', 'Mic3 – microfone próximo à câmera frontal', 'Sensor / Áudio / Frontal', 'Códigos que mencionam mic3 indicam falha no microfone próximo à câmera frontal. Em muitos casos vem junto de histórico de troca de tela ou impacto na parte superior do aparelho.', '• Verificar se a tela já foi trocada ou sofreu impacto;\n• Testar com tela completa de teste (com flex frontal bom);\n• Inspecionar o flex frontal e o conector da câmera/frontal na placa;\n• Observar sinais de oxidação próximo à câmera frontal.', 'Substituir o conjunto frontal (tela + flex + micro frontal) por peça confiável. Se o panic permanecer, rastrear as linhas de mic3 na placa, verificando trilhas, resistores em série e possíveis danos após queda ou líquido.', 'iPhone 6s–12 / X / XR / XS / 11 / 12', 'missing'),
(67, 'mic4', 'substring', 'Mic4 – microfone inferior (lado oposto ao mic1)', 'Sensor / Áudio / Inferior', 'Mic4 é citado em alguns guias como o microfone inferior oposto ao mic1. Falhas nele costumam estar ligadas a danos na carcaça inferior, impacto na região do alto-falante ou trocas mal feitas na parte de baixo.', '• Verificar se a parte inferior do aparelho foi amassada ou trocada;\n• Testar com flex inferior completo (alto-falante + microfones) de teste;\n• Checar o conector correspondente na placa para oxidação ou pinos tortos.', 'Trocar o conjunto de áudio inferior (alto-falante/mic) e validar. Persistindo, seguir trilhas de mic4 na placa e avaliar componentes em série que podem ter aberto/entrado em curto após impacto ou oxidação.', 'iPhone 6s–12 / SE 2020 / X / XR / XS / 11 / 12', 'missing'),
(68, 'mic-temp-sens2', 'substring', 'mic-temp-sens2 – sensor térmico associado ao Mic2', 'Sensor / Áudio / Temperatura', 'Mensagens envolvendo \"mic-temp-sens2\" são apontadas em guias de panic como ligadas ao mesmo conjunto do Mic2 (flex lateral/power próximo ao flash), muito reportado em iPhone 11. Normalmente aparece em logs com thermalmonitord e missing sensor(s) relacionados.', '• Verificar histórico de troca de carcaça ou flex lateral (power/flash/mic);\n• Testar com flex lateral original ou de excelente procedência;\n• Inspecionar conector e região da placa correspondente, procurando oxidação ou trilhas trincadas.', 'Trocar o flex lateral/power completo, priorizando peça de alta qualidade. Se o panic continuar, rastrear a linha de temperatura associada ao mic-temp-sens2 na placa, verificando filtros/resistores em série e possível dano por impacto ou calor.', 'iPhone 11 / 11 Pro / 11 Pro Max (pode aparecer em outros  X–12)', 'full'),
(69, 'AOP PANIC - PressureController', 'substring', 'AOP PANIC – PressureController (barômetro / pressão)', 'Barômetro / Dock / AOP', 'Guia de panics cita \"AOP PANIC – PressureController\" como falha de barômetro, normalmente em modelos X e superiores, onde o sensor fica em flex próximo ao vibra e microfone inferior. Pode surgir após troca de dock ou dano por líquido na região inferior. ', '• Verificar histórico de contato com líquido na parte inferior;\n• Testar com dock/flex inferior original ou de ótima qualidade;\n• Inspecionar região do barômetro na placa e no flex (quando exposto) em microscópio;\n• Conferir conector correspondente na placa quanto a oxidação/resso-derrame de solda.', 'Trocar o flex inferior completo (dock + sensores/barômetro) por peça confiável. Se o panic permanecer, rastrear as linhas do barômetro na placa, verificando resistores/filtros em série e, em último caso, considerar reparo avançado em AOP/área de sensores.', 'iPhone X–12 / 11 / 12 / 13', 'panic'),
(70, 'AppleSocHot: hot hot hot', 'substring', 'AppleSocHot – CPU muito quente / possível falha em CP/CPU', 'CPU / Temperatura / Estrutural', 'Mensagens que incluem \"AppleSocHot: hot hot hot\" são citadas em listas de panics como típicas de iPhone 7, indicando que o SoC está excedendo limites de temperatura. Costuma acompanhar problemas estruturais (CPU reball antigo, placa empenada ou curto em linhas principais).', '• Verificar se o aparelho já passou por reball/“reflow” de CPU ou grandes reparos na placa;\n• Inspecionar empeno visual da placa;\n• Monitorar consumo na fonte durante o boot, observando aquecimento exagerado na região de CPU;\n• Conferir se há outros panics associados (Kernel data abort, etc.).', 'Em muitos casos o reparo exige trabalho avançado: reball da CPU, retrabalho das camadas da placa ou substituição completa do board. Antes disso, descartar curtos em linhas principais e componentes periféricos que possam estar sobrecarregando o SoC.', 'Principalmente iPhone 7 / 7 Plus (pode aparecer em outros)', 'panic'),
(71, 'AGXG10P BO NMI', 'substring', 'AGXG10P BO NMI – possível falha de camadas / GPU', 'GPU / Estrutural / Placa', 'Códigos que envolvem AGXG10P BO NMI são associados em guias de panic a falha de camadas da placa ou problemas na região de GPU, principalmente em modelos mais novos. Pode estar ligado a soldas fatigadas entre CPU/GPU e a placa.', '• Verificar histórico de quedas fortes, empeno ou aquecimento excessivo;\n• Checar se já foi feito reball/reflow na região de CPU/GPU;\n• Monitorar comportamento em fonte e aquecimento localizado com câmera térmica, se disponível.', 'Tratado como defeito estrutural de placa: pode envolver reball em CPU/GPU ou trabalho em camadas da placa, com alto risco. Geralmente recomenda-se priorizar backup de dados e, em muitos casos, sugerir troca de placa ao cliente.', 'iPhone 8 / X e superiores', 'panic'),
(72, 'GFX GPU', 'substring', 'GFX GPU – possível falha de CPU/GPU (muito visto em iPhone 8)', 'GPU / CPU', 'Relatos em guias de reparo apontam \"GFX GPU\" como panic ligado a falha na região de CPU/GPU, notavelmente em iPhone 8. Muitas vezes é consequência de aquecimento, empeno da placa ou reparos anteriores mal executados.', '• Investigar histórico de quedas, aquecimento excessivo ou reflow na placa;\n• Verificar se há outros erros combinados (Kernel data abort, etc.);\n• Monitorar consumo e temperatura da região de CPU/GPU em fonte e câmera térmica.', 'Na prática, frequentemente classificado como defeito estrutural de placa, com reparo de alto risco (reball de CPU/GPU ou substituição de board). Importante deixar claro para o cliente a chance de insucesso e priorizar backup.', 'Principalmente iPhone 8 / 8 Plus (pode aparecer em X–11)', 'panic'),
(73, 'AppleBCMWLAN', 'substring', 'AppleBCMWLAN – circuito Wi-Fi / Bluetooth', 'Wi-Fi / Bluetooth', 'Quando aparece AppleBCMWLAN em panics, guias de reparo relacionam ao circuito de Wi-Fi/Bluetooth (BCM). Pode estar ligado a defeito no CI de Wi-Fi, trilhas associadas ou danos após ressolda na região.', '• Verificar se o Wi-Fi/Bluetooth apresenta falhas no uso normal (não ativa, cinza, instável);\n• Checar histórico de reparos na região de Wi-Fi;\n• Inspecionar o CI de Wi-Fi/BT sob microscópio quanto a ressolda mal feita ou sinais de calor excessivo.', 'Em muitos casos será necessário retrabalho avançado: reball ou troca do CI de Wi-Fi/BT. Sempre avaliar risco para integridade da placa e deixar claro para o cliente que é um reparo delicado.', 'iPhone 6–8 / X e alguns posteriores', 'full'),
(74, 'Apcie (wlan)', 'substring', 'APCIE (wlan) – falha de Wi-Fi via barramento PCIe', 'Wi-Fi / PCIe', 'Códigos do tipo \"Apcie (wlan)\" são descritos em listas de panics como falhas de comunicação do Wi-Fi no barramento PCIe. Isso reforça suspeita de defeito no CI de Wi-Fi ou em trilhas associadas entre SoC e módulo WLAN.', '• Testar funcionamento de Wi-Fi em uso normal;\n• Checar histórico de tratamento térmico na região de Wi-Fi;\n• Inspecionar soldas e trilhas ao redor do CI WLAN.', 'Reparo envolve normalmente reball/troca do CI de Wi-Fi ou correção de trilhas no barramento PCIe. É serviço avançado de microsoldagem, com risco considerável, devendo ser bem alinhado com o cliente.', 'iPhone 6s–X / 8 / 8 Plus / X / XR / XS', 'full'),
(75, 'Apcie (bt)', 'substring', 'APCIE (bt) – falha na comunicação Bluetooth', 'Bluetooth / PCIe', 'Semelhante ao Apcie (wlan), mas focado em Bluetooth. Indica problema de comunicação do módulo de BT via barramento PCIe, podendo ser o próprio CI combo (Wi-Fi/BT) ou trilhas entre ele e o SoC.', '• Verificar funcionamento do Bluetooth (ativa, emparelha, cai conexão);\n• Inspecionar visualmente a região de Wi-Fi/BT na placa;\n• Avaliar histórico de quedas ou calor extremo na área.', 'Normalmente demanda reball ou troca do CI combo Wi-Fi/BT. Se houver também Apcie (wlan) no mesmo log, a suspeita de defeito no próprio CI combo aumenta.', 'iPhone 6s–X / 8 / 8 Plus / X / XR / XS', 'full');
INSERT INTO `panic_padroes` (`id`, `chave`, `tipo_match`, `componente`, `categoria`, `causa_provavel`, `testes_sugeridos`, `solucao_sugerida`, `modelos_comuns`, `escopo`) VALUES
(76, 'Apple tristar2', 'substring', 'Apple tristar2 – CI de carga / USB (Tristar)', 'Carga / USB', 'Mensagens com \"Apple tristar2\" nos panics são associadas ao CI de carga/USB (Tristar) e suas linhas com Tigris/PPM. Indicam possíveis falhas na comunicação USB, problemas ao carregar ou reconhecer cabos/acessórios.', '• Levantar histórico de uso com cabos paralelos/carregadores de baixa qualidade;\n• Testar portas USB diferentes e cabos originais;\n• Inspecionar região de Tristar/Tigris na placa para sinais de oxidação ou ressolda anterior.', 'Reparo típico é a troca do Tristar (e, se necessário, Tigris) com técnica de microsoldagem. Após substituição, validar se panics cessaram e se recarga/dados voltaram ao normal.', 'iPhone 6–8 / SE / alguns X-series que usam Tristar2', 'full'),
(77, 'Apple PPM', 'substring', 'Apple PPM – linha de carga (Lightning / Tristar / Tigris)', 'Carga / Power', 'Guias de panic indicam \"Apple PPM\" em erros relacionados a fluxo de energia na linha de carga (Lightning), envolvendo Tristar/Tigris e circuitos associados. Pode aparecer com sintomas de carregamento intermitente ou panics durante a carga.', '• Verificar comportamento de carga (entra e sai, trava em certo percentual);\n• Testar com cabo/carregador originais;\n• Inspecionar região de Tristar/Tigris e conector de carga na placa.', 'Reparo geralmente passa por análise completa da linha de carga, podendo incluir troca de Tristar/Tigris, revisão de filtros e componentes em série e, em casos de dano grave, intervenção mais ampla na região de power.', 'iPhone 6–8 / SE / X', 'full'),
(78, 'Lm3539', 'substring', 'LM3539 – driver de backlight', 'Backlight / Tela', 'O código LM3539 em panics é associado ao driver de backlight, em especial em modelos Plus. Indica que o circuito de iluminação da tela está com falha, seja no CI, trilhas ou componentes ao redor.', '• Verificar histórico de troca de tela ou reparos na região de backlight;\n• Medir tensões de backlight na placa;\n• Inspecionar o CI LM3539 e componentes próximos em microscópio.', 'Reparo consiste em trocar o driver de backlight (LM3539) e revisar componentes da linha (indutores, diodos, resistores). Deve ser feito por técnico com prática em microsoldagem, dado o risco à placa.', 'iPhone 6 Plus / 6s Plus / 7 Plus / 8 Plus', 'full'),
(79, 'Dart-dispo SMMU error', 'substring', 'Dart-dispo SMMU error – possível falha na câmera traseira principal', 'Câmera traseira', 'Listas de panic apontam \"Dart-dispo SMMU error\" como erro associado à câmera traseira principal ou à comunicação dela com o sistema. Pode surgir após queda na região da câmera, troca da câmera ou dano no conector.', '• Verificar se a câmera traseira funciona (abre app, foco, instabilidade);\n• Testar com câmera traseira de teste/original;\n• Inspecionar conector da câmera na placa, procurando oxidação ou pinos danificados.', 'Substituir a câmera traseira por peça de boa procedência e validar. Se o panic continuar, verificar trilhas da linha de câmera e, em último caso, considerar defeito de placa na região de interface da câmera.', 'iPhone X e superiores (inclui 11/12/13)', 'full');

-- --------------------------------------------------------

--
-- Estrutura para tabela `servicos_padrao`
--

CREATE TABLE `servicos_padrao` (
  `id` int(10) UNSIGNED NOT NULL,
  `tenant_id` int(10) UNSIGNED NOT NULL,
  `shop_id` int(10) UNSIGNED DEFAULT NULL,
  `nome` varchar(100) NOT NULL,
  `ativo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `servicos_padrao`
--

INSERT INTO `servicos_padrao` (`id`, `tenant_id`, `shop_id`, `nome`, `ativo`, `created_at`, `updated_at`) VALUES
(1, 4, 3, 'Tela', 1, '2025-11-17 09:34:30', NULL),
(2, 4, 3, 'Bateria', 1, '2025-11-17 10:55:19', NULL),
(3, 4, 3, 'Power', 1, '2025-11-17 22:54:52', NULL),
(4, 5, 4, 'Tela', 1, '2025-11-21 11:56:28', NULL),
(5, 5, 4, 'Conector', 1, '2025-11-21 16:55:47', NULL),
(6, 5, 4, 'Vidro', 1, '2025-11-21 16:55:59', NULL),
(7, 5, 4, 'Bateria', 1, '2025-11-21 16:56:09', NULL),
(8, 5, 4, 'Tampa', 1, '2025-11-21 16:56:19', NULL),
(9, 5, 4, 'Fpc', 1, '2025-11-21 16:56:29', NULL);

-- --------------------------------------------------------

--
-- Estrutura para tabela `shops`
--

CREATE TABLE `shops` (
  `id` int(10) UNSIGNED NOT NULL,
  `tenant_id` int(10) UNSIGNED NOT NULL,
  `nome` varchar(120) NOT NULL,
  `status` enum('ativo','inativo') NOT NULL DEFAULT 'ativo',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `shops`
--

INSERT INTO `shops` (`id`, `tenant_id`, `nome`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, 'Loja Padrão', 'ativo', '2025-11-07 10:31:39', '2025-11-07 10:31:39'),
(2, 3, 'Loja 1', '', '2025-11-07 11:22:47', '2025-11-07 11:22:47'),
(3, 4, 'Loja 1', '', '2025-11-07 11:27:34', '2025-11-07 11:27:34'),
(4, 5, 'Loja 1', '', '2025-11-07 11:57:12', '2025-11-07 11:57:12');

-- --------------------------------------------------------

--
-- Estrutura para tabela `shop_msg_templates`
--

CREATE TABLE `shop_msg_templates` (
  `tenant_id` int(11) NOT NULL,
  `shop_id` int(11) NOT NULL,
  `pendente` text DEFAULT NULL,
  `em_andamento` text DEFAULT NULL,
  `orcamento` text DEFAULT NULL,
  `aguardando_retirada` text DEFAULT NULL,
  `concluido` text DEFAULT NULL,
  `notify_auto` tinyint(1) NOT NULL DEFAULT 1,
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `shop_msg_templates`
--

INSERT INTO `shop_msg_templates` (`tenant_id`, `shop_id`, `pendente`, `em_andamento`, `orcamento`, `aguardando_retirada`, `concluido`, `notify_auto`, `updated_at`) VALUES
(1, 1, NULL, NULL, NULL, NULL, NULL, 1, '2025-11-12 18:26:30'),
(4, 3, '', '', '', '', '', 1, '2025-11-13 16:27:00'),
(5, 4, 'Olá {NOME}, o aparelho {MODELO}, acaba de dar entrada na assistencia tecnica.', '', '', 'Olá {NOME}! Seu {MODELO} está pronto e aguardando retirada!\n', 'Olá {NOME}, o aparelho {MODELO} foi retirado!', 1, '2025-11-14 17:06:29');

-- --------------------------------------------------------

--
-- Estrutura para tabela `shop_print_prefs`
--

CREATE TABLE `shop_print_prefs` (
  `tenant_id` int(11) NOT NULL,
  `shop_id` int(11) NOT NULL,
  `print_type` varchar(24) NOT NULL DEFAULT 'A4',
  `per_page` int(11) NOT NULL DEFAULT 1,
  `per2_layout` varchar(8) DEFAULT NULL,
  `logo_url` varchar(255) DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `custom_w_mm` int(11) DEFAULT NULL,
  `custom_h_mm` int(11) DEFAULT NULL,
  `margin_top_mm` int(11) DEFAULT NULL,
  `margin_side_mm` int(11) DEFAULT NULL,
  `auto_print` tinyint(1) NOT NULL DEFAULT 0,
  `auto_save_pdf` tinyint(1) NOT NULL DEFAULT 0,
  `print_logo_url` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `shop_print_prefs`
--

INSERT INTO `shop_print_prefs` (`tenant_id`, `shop_id`, `print_type`, `per_page`, `per2_layout`, `logo_url`, `updated_at`, `custom_w_mm`, `custom_h_mm`, `margin_top_mm`, `margin_side_mm`, `auto_print`, `auto_save_pdf`, `print_logo_url`) VALUES
(1, 1, 'A4', 2, 'V', NULL, '2025-11-13 20:27:11', NULL, NULL, NULL, NULL, 0, 0, NULL),
(4, 3, 'A4', 2, 'H', NULL, '2025-11-22 14:41:00', NULL, NULL, NULL, NULL, 0, 0, 'uploads/print_logos/t4_s3.png'),
(5, 4, 'A4', 2, 'H', NULL, '2025-11-14 17:06:29', NULL, NULL, NULL, NULL, 0, 0, NULL);

-- --------------------------------------------------------

--
-- Estrutura para tabela `shop_team_prefs`
--

CREATE TABLE `shop_team_prefs` (
  `tenant_id` int(11) NOT NULL,
  `shop_id` int(11) NOT NULL,
  `copy_panel_updates` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `shop_team_prefs`
--

INSERT INTO `shop_team_prefs` (`tenant_id`, `shop_id`, `copy_panel_updates`, `updated_at`) VALUES
(1, 1, 0, '2025-11-12 18:26:30'),
(4, 3, 0, '2025-11-12 18:17:57'),
(5, 4, 0, '2025-11-14 16:25:05');

-- --------------------------------------------------------

--
-- Estrutura para tabela `tenants`
--

CREATE TABLE `tenants` (
  `id` int(10) UNSIGNED NOT NULL,
  `nome` varchar(120) NOT NULL,
  `slug` varchar(120) NOT NULL,
  `status` enum('ativo','inativo') NOT NULL DEFAULT 'ativo',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `tenants`
--

INSERT INTO `tenants` (`id`, `nome`, `slug`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Tenant Default', 'tenant-default', 'ativo', '2025-11-07 10:31:39', '2025-11-07 10:31:39'),
(3, 'João Lucas', 'joo-lucas', 'ativo', '2025-11-07 11:22:47', '2025-11-07 11:22:47'),
(4, 'Lojas V10', 'daniel-godoy', 'ativo', '2025-11-07 11:27:34', '2025-11-14 11:30:36'),
(5, 'João Lucas', 'joo-lucas-2', 'ativo', '2025-11-07 11:57:12', '2025-11-07 11:57:12');

-- --------------------------------------------------------

--
-- Estrutura para tabela `wa_devices`
--

CREATE TABLE `wa_devices` (
  `id` int(11) NOT NULL,
  `tenant_id` int(11) NOT NULL,
  `shop_id` int(11) NOT NULL,
  `device_key` varchar(191) NOT NULL,
  `base_url` varchar(255) DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `wa_devices`
--

INSERT INTO `wa_devices` (`id`, `tenant_id`, `shop_id`, `device_key`, `base_url`, `active`, `created_at`, `updated_at`) VALUES
(1, 4, 3, 'shop4_3_default', 'http://127.0.0.1:3001', 1, '2025-11-08 12:53:51', '2025-11-08 12:53:51'),
(2, 5, 4, 'shop5_4_default', 'http://127.0.0.1:3001', 1, '2025-11-08 12:55:12', '2025-11-08 12:55:12'),
(3, 1, 1, 'shop1_1_default', 'http://127.0.0.1:3001', 1, '2025-11-12 18:26:30', '2025-11-12 18:26:30');

--
-- Índices para tabelas despejadas
--

--
-- Índices de tabela `clientes`
--
ALTER TABLE `clientes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_clientes_id_tenant` (`id`,`tenant_id`),
  ADD UNIQUE KEY `uq_clientes_tenant_shop_cpf` (`tenant_id`,`shop_id`,`cpf`),
  ADD KEY `idx_nome` (`nome`),
  ADD KEY `idx_tel` (`telefone`),
  ADD KEY `idx_cidade` (`cidade`),
  ADD KEY `idx_uf` (`uf`),
  ADD KEY `idx_data` (`data_cadastro`),
  ADD KEY `ix_clientes_tenant` (`tenant_id`,`id`),
  ADD KEY `ix_clientes_tenant_nome` (`tenant_id`,`nome`),
  ADD KEY `ix_clientes_tenant_cpf` (`tenant_id`,`cpf`),
  ADD KEY `ix_clientes_shop` (`shop_id`);

--
-- Índices de tabela `login`
--
ALTER TABLE `login`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_login_email` (`email`),
  ADD UNIQUE KEY `uq_login_tenant_email` (`tenant_id`,`email`),
  ADD UNIQUE KEY `uniq_email_global` (`email`),
  ADD UNIQUE KEY `uq_login_handle` (`handle`),
  ADD UNIQUE KEY `handle` (`handle`),
  ADD UNIQUE KEY `uq_login_tenant_handle` (`tenant_id`,`handle`),
  ADD UNIQUE KEY `uniq_handle_global` (`handle`),
  ADD KEY `ix_login_tenant` (`tenant_id`),
  ADD KEY `ix_login_shop` (`shop_id`);

--
-- Índices de tabela `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_tenant_shop` (`tenant_id`,`shop_id`),
  ADD KEY `idx_tenant_user` (`tenant_id`,`user_id`),
  ADD KEY `idx_unread` (`tenant_id`,`shop_id`,`user_id`,`is_read`),
  ADD KEY `idx_created` (`tenant_id`,`created_at`);

--
-- Índices de tabela `ordens_servico`
--
ALTER TABLE `ordens_servico`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_ordens_conclusao` (`data_conclusao`),
  ADD KEY `idx_client` (`client_id`),
  ADD KEY `idx_os_status` (`status`),
  ADD KEY `idx_os_data_entrada` (`data_entrada`),
  ADD KEY `idx_os_atualizado_em` (`atualizado_em`),
  ADD KEY `ix_os_tenant` (`tenant_id`,`id`),
  ADD KEY `ix_os_tenant_status` (`tenant_id`,`status`),
  ADD KEY `ix_os_tenant_data_entrada` (`tenant_id`,`data_entrada`),
  ADD KEY `ix_os_shop` (`shop_id`),
  ADD KEY `idx_os_responsavel` (`responsavel_id`);

--
-- Índices de tabela `ordens_servico_logs`
--
ALTER TABLE `ordens_servico_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_tenant_shop` (`tenant_id`,`shop_id`),
  ADD KEY `idx_os` (`os_id`),
  ADD KEY `idx_data` (`criado_em`);

--
-- Índices de tabela `panic_padroes`
--
ALTER TABLE `panic_padroes`
  ADD PRIMARY KEY (`id`);

--
-- Índices de tabela `servicos_padrao`
--
ALTER TABLE `servicos_padrao`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_servico_por_loja` (`tenant_id`,`shop_id`,`nome`),
  ADD KEY `idx_servicos_tenant_shop` (`tenant_id`,`shop_id`);

--
-- Índices de tabela `shops`
--
ALTER TABLE `shops`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_shops_tenant_nome` (`tenant_id`,`nome`),
  ADD KEY `ix_shops_tenant` (`tenant_id`);

--
-- Índices de tabela `shop_msg_templates`
--
ALTER TABLE `shop_msg_templates`
  ADD PRIMARY KEY (`tenant_id`,`shop_id`);

--
-- Índices de tabela `shop_print_prefs`
--
ALTER TABLE `shop_print_prefs`
  ADD PRIMARY KEY (`tenant_id`,`shop_id`);

--
-- Índices de tabela `shop_team_prefs`
--
ALTER TABLE `shop_team_prefs`
  ADD PRIMARY KEY (`tenant_id`,`shop_id`);

--
-- Índices de tabela `tenants`
--
ALTER TABLE `tenants`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_tenants_slug` (`slug`);

--
-- Índices de tabela `wa_devices`
--
ALTER TABLE `wa_devices`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_tenant_shop_device` (`tenant_id`,`shop_id`,`device_key`),
  ADD KEY `idx_active` (`tenant_id`,`shop_id`,`active`);

--
-- AUTO_INCREMENT para tabelas despejadas
--

--
-- AUTO_INCREMENT de tabela `clientes`
--
ALTER TABLE `clientes`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1038;

--
-- AUTO_INCREMENT de tabela `login`
--
ALTER TABLE `login`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT de tabela `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT de tabela `ordens_servico`
--
ALTER TABLE `ordens_servico`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10704;

--
-- AUTO_INCREMENT de tabela `ordens_servico_logs`
--
ALTER TABLE `ordens_servico_logs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=238;

--
-- AUTO_INCREMENT de tabela `panic_padroes`
--
ALTER TABLE `panic_padroes`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=80;

--
-- AUTO_INCREMENT de tabela `servicos_padrao`
--
ALTER TABLE `servicos_padrao`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT de tabela `shops`
--
ALTER TABLE `shops`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de tabela `tenants`
--
ALTER TABLE `tenants`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de tabela `wa_devices`
--
ALTER TABLE `wa_devices`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Restrições para tabelas despejadas
--

--
-- Restrições para tabelas `clientes`
--
ALTER TABLE `clientes`
  ADD CONSTRAINT `fk_clientes_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_clientes_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON UPDATE CASCADE;

--
-- Restrições para tabelas `login`
--
ALTER TABLE `login`
  ADD CONSTRAINT `fk_login_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_login_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON UPDATE CASCADE;

--
-- Restrições para tabelas `ordens_servico`
--
ALTER TABLE `ordens_servico`
  ADD CONSTRAINT `fk_os_client` FOREIGN KEY (`client_id`) REFERENCES `clientes` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_os_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_os_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON UPDATE CASCADE;

--
-- Restrições para tabelas `shops`
--
ALTER TABLE `shops`
  ADD CONSTRAINT `fk_shops_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
