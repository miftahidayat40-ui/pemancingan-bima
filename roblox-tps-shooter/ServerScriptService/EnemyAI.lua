-- ServerScriptService/EnemyAI.lua
-- Script. Spawn, mengejar player, menyerang, mati, lalu respawn.

local Players = game:GetService("Players")
local ReplicatedStorage = game:GetService("ReplicatedStorage")
local Config = require(ReplicatedStorage:WaitForChild("TPSConfig"))

local enemiesFolder = workspace:FindFirstChild("Enemies")
if not enemiesFolder then
	enemiesFolder = Instance.new("Folder")
	enemiesFolder.Name = "Enemies"
	enemiesFolder.Parent = workspace
end

local active = {}
local lastAttack = {}

local function award(player, kills, score)
	if not player or not player:IsA("Player") then return end
	local ls = player:FindFirstChild("leaderstats")
	if not ls then return end
	local k = ls:FindFirstChild("Kills")
	local sc = ls:FindFirstChild("Score")
	if k then k.Value = k.Value + kills end
	if sc then sc.Value = sc.Value + score end
end

local function awardByName(name, kills, score)
	if not name or name == "Enemy" then return end
	local player = Players:FindFirstChild(name)
	if player and player:IsA("Player") then award(player, kills, score) end
end

local function getSpawnPositions()
	local spawns = {}
	local folder = workspace:FindFirstChild("EnemySpawns")
	if folder then
		for _, obj in ipairs(folder:GetChildren()) do
			if obj:IsA("BasePart") then
				table.insert(spawns, obj.Position)
			end
		end
	end

	if #spawns == 0 then
		for i = 1, 8 do
			local a = i * math.pi / 4
			table.insert(spawns, Vector3.new(math.cos(a) * 32, 0, math.sin(a) * 32))
		end
	end

	return spawns
end

local function makePart(name, size, cf, color, parent)
	local p = Instance.new("Part")
	p.Name = name
	p.Size = size
	p.CFrame = cf
	p.Color = color
	p.CanCollide = name ~= "HumanoidRootPart"
	p.Parent = parent
	return p
end

local function weldJoint(a, b)
	local m = Instance.new("Motor6D")
	m.Part0 = a
	m.Part1 = b
	m.C0 = a.CFrame:inverse() * b.CFrame
	m.C1 = CFrame.new()
	m.Parent = a
end

local function spawnEnemy(index, spawnPos)
	local model = Instance.new("Model")
	model.Name = "Enemy" .. index
	model:SetAttribute("IsEnemy", true)

	local base = CFrame.new(spawnPos + Vector3.new(0, 3, 0))
	local skin = Color3.fromRGB(150, 70, 70)
	local dark = Color3.fromRGB(80, 40, 40)

	local root = makePart("HumanoidRootPart", Vector3.new(2, 2, 1), base, skin, model)
	root.Transparency = 1

	local torso = makePart("Torso", Vector3.new(2, 2, 1), base * CFrame.new(0, -1, 0), skin, model)
	local head = makePart("Head", Vector3.new(1.5, 1.5, 1.5), base * CFrame.new(0, 1, 0), skin, model)
	local rArm = makePart("RightArm", Vector3.new(1, 2, 1), base * CFrame.new(1.75, -1, 0), skin, model)
	local lArm = makePart("LeftArm", Vector3.new(1, 2, 1), base * CFrame.new(-1.75, -1, 0), skin, model)
	local rLeg = makePart("RightLeg", Vector3.new(1, 2, 1), base * CFrame.new(0.5, -3, 0), dark, model)
	local lLeg = makePart("LeftLeg", Vector3.new(1, 2, 1), base * CFrame.new(-0.5, -3, 0), dark, model)

	weldJoint(root, torso)
	weldJoint(torso, head)
	weldJoint(torso, rArm)
	weldJoint(torso, lArm)
	weldJoint(torso, rLeg)
	weldJoint(torso, lLeg)

	local humanoid = Instance.new("Humanoid")
	humanoid.Name = "Humanoid"
	humanoid.MaxHealth = Config.EnemyHealth
	humanoid.Health = Config.EnemyHealth
	humanoid.WalkSpeed = Config.EnemyWalkSpeed
	humanoid.Parent = model

	model.PrimaryPart = root
	model.Parent = enemiesFolder
	active[index] = model

	humanoid.Died:Connect(function()
		if model:GetAttribute("Dead") then return end
		model:SetAttribute("Dead", true)

		awardByName(model:GetAttribute("LastAttacker"), 1, 100)

		lastAttack[model] = nil
		task.wait(Config.EnemyRespawn)
		if active[index] == model then active[index] = nil end
		if model.Parent then model:Destroy() end

		local spawns = getSpawnPositions()
		spawnEnemy(index, spawns[((index - 1) % #spawns) + 1])
	end)

	return model
end

local function nearestPlayer(position)
	local bestCharacter, bestDistance
	for _, player in ipairs(Players:GetPlayers()) do
		local character = player.Character
		local humanoid = character and character:FindFirstChildOfClass("Humanoid")
		local root = character and character:FindFirstChild("HumanoidRootPart")
		if humanoid and root and humanoid.Health > 0 then
			local distance = (root.Position - position).Magnitude
			if not bestDistance or distance < bestDistance then
				bestDistance = distance
				bestCharacter = character
			end
		end
	end
	return bestCharacter, bestDistance
end

task.wait(1)
local spawns = getSpawnPositions()
for i = 1, Config.EnemyCount do
	spawnEnemy(i, spawns[((i - 1) % #spawns) + 1])
end

while true do
	task.wait(0.25)
	for _, enemy in pairs(active) do
		if enemy.Parent and not enemy:GetAttribute("Dead") then
			local humanoid = enemy:FindFirstChildOfClass("Humanoid")
			local root = enemy.PrimaryPart
			if humanoid and root and humanoid.Health > 0 then
				local target, distance = nearestPlayer(root.Position)
				if target then
					local targetRoot = target:FindFirstChild("HumanoidRootPart")
					if targetRoot then
						humanoid:MoveTo(targetRoot.Position)

						if distance <= Config.EnemyAttackRange then
							local now = os.clock()
							if now - (lastAttack[enemy] or 0) >= Config.EnemyAttackDelay then
								lastAttack[enemy] = now
								local targetHumanoid = target:FindFirstChildOfClass("Humanoid")
								target:SetAttribute("LastAttacker", "Enemy")
								targetHumanoid:TakeDamage(Config.EnemyDamage)
							end
						end
					end
				end
			end
		end
	end
end
