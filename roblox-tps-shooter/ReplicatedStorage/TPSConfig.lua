-- ReplicatedStorage/TPSConfig.lua
-- ModuleScript. Dipakai bersama oleh server dan client.

local Config = {
	-- Senjata
	MagSize = 30,
	Reserve = 120,
	Damage = 25,
	HeadshotMultiplier = 2,
	FireDelay = 0.115,
	ReloadTime = 1.8,
	Range = 260,
	HipSpread = 0.018,
	AimSpread = 0.004,

	-- Kamera TPS
	HipFOV = 70,
	AimFOV = 48,
	HipDistance = 7.5,
	HipHeight = 2.6,
	HipSide = 1.4,
	AimDistance = 4.2,
	AimHeight = 1.9,
	AimSide = 0.75,
	CameraHeight = 1.35,
	CameraSmooth = 12,
	RecoilKick = 0.045,
	RecoilDecay = 10,
	-- Posisi senjata relatif terhadap HumanoidRootPart: kanan, sedikit atas, ke depan.
	GunOffset = CFrame.new(0.85, 0.35, -1.15),

	-- Musuh
	EnemyCount = 6,
	EnemyHealth = 100,
	EnemyWalkSpeed = 11,
	EnemyDamage = 12,
	EnemyAttackRange = 4.5,
	EnemyAttackDelay = 1.1,
	EnemyRespawn = 5,
}

return Config
