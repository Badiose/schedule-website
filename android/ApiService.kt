// android/ApiService.kt — заготовка Kotlin-клиента (Retrofit)
package com.college.schedule

import retrofit2.http.GET
import retrofit2.http.Query
import retrofit2.Retrofit
import retrofit2.converter.gson.GsonConverterFactory

data class Lesson(
    val lesson_num: Int,
    val subject: String,
    val teacher: String,
    val room: String,
    val is_replacement: Boolean,
    val comment: String? = null
)

data class ScheduleResponse(
    val group_id: Int,
    val date: String,
    val weekday: Int,
    val lessons: List<Lesson>
)

interface ScheduleApi {
    @GET("api/schedule.php")
    suspend fun getSchedule(
        @Query("group_id") groupId: Int,
        @Query("date") date: String
    ): ScheduleResponse
}

fun provideApi(baseUrl: String = "http://10.0.2.2:8080/"): ScheduleApi =
    Retrofit.Builder()
        .baseUrl(baseUrl)
        .addConverterFactory(GsonConverterFactory.create())
        .build()
        .create(ScheduleApi::class.java)
