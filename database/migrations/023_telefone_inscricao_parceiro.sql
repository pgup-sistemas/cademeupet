USE `cademeupet`;

ALTER TABLE `parceiro_inscricoes`
  ADD COLUMN IF NOT EXISTS `telefone` varchar(20) DEFAULT NULL;
