package org.example.project

import android.content.Context
import android.content.SharedPreferences
import androidx.compose.runtime.Composable
import androidx.compose.runtime.remember
import androidx.compose.ui.platform.LocalContext
import kotlinx.serialization.encodeToString
import kotlinx.serialization.json.Json

class AndroidSessionManager(private val context: Context) : SessionManager {

    private val prefs: SharedPreferences by lazy {
        context.getSharedPreferences("energym_session", Context.MODE_PRIVATE)
    }

    private val json = Json { ignoreUnknownKeys = true }

    private val TOKEN_KEY = "jwt_token"
    private val LAST_DECREMENT_KEY = "last_decrement_date"
    private val LAST_KNOWN_DAYS_KEY = "last_known_days"
    private val USER_DATA_KEY = "user_data"
    private val GOAL_KEY = "user_goal"

    override fun isLoggedIn(): Boolean {
        return getToken() != null
    }

    override fun saveSession(token: String) {
        prefs.edit().putString(TOKEN_KEY, token).apply()
    }

    override fun getToken(): String? {
        return prefs.getString(TOKEN_KEY, null)
    }

    override fun clearSession() {
        prefs.edit().remove(TOKEN_KEY).remove(USER_DATA_KEY).apply()
    }

    override fun getLastDecrementDate(): String? {
        return prefs.getString(LAST_DECREMENT_KEY, null)
    }

    override fun saveLastDecrementDate(date: String) {
        prefs.edit().putString(LAST_DECREMENT_KEY, date).apply()
    }

    override fun getLastKnownDays(): Int {
        return prefs.getInt(LAST_KNOWN_DAYS_KEY, 0)
    }

    override fun saveLastKnownDays(days: Int) {
        prefs.edit().putInt(LAST_KNOWN_DAYS_KEY, days).apply()
    }

    override fun saveUserData(user: UserInfo) {
        try {
            val userDataString = json.encodeToString(user)
            prefs.edit().putString(USER_DATA_KEY, userDataString).apply()
        } catch (e: Exception) {
            e.printStackTrace()
        }
    }

    override fun getUserData(): UserInfo? {
        val userDataString = prefs.getString(USER_DATA_KEY, null)
        return if (userDataString != null) {
            try {
                json.decodeFromString<UserInfo>(userDataString)
            } catch (e: Exception) {
                null
            }
        } else null
    }

    override fun getGoal(): String? {
        return prefs.getString(GOAL_KEY, null)
    }

    override fun saveGoal(goal: String) {
        prefs.edit().putString(GOAL_KEY, goal).apply()
    }
}

@Composable
actual fun rememberSessionManager(): SessionManager {
    val context = LocalContext.current
    return remember { AndroidSessionManager(context) }
}
